<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\BookingCharge;
use App\Models\Campaign;
use App\Models\Coupon;
use App\Models\Guest;
use App\Models\LoyaltyTransaction;
use App\Models\Review;
use App\Models\ServiceRequest;
use App\Models\Setting;
use App\Models\User;
use App\Services\Sms\SmsService;
use App\Services\Sms\Templates;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * The guest's stay: check-in, room service, extend / late checkout, review, loyalty points,
 * thank-you message, win-back offers and marketing campaigns.
 */
class GuestService
{
    public function __construct(private SmsService $sms, private AvailabilityService $availability) {}

    public function checkIn(Booking $booking): void
    {
        abort_unless($booking->status === BookingStatus::Confirmed && ! $booking->checked_out_at, 422, 'الحجز غير مؤكد أو انتهى.');
        if ($booking->checked_in_at) {
            return;
        }
        $booking->update(['checked_in_at' => now()]);
        Guest::forBooking($booking);
        $this->sms->checkedIn($booking->fresh());
    }

    /** After check-out: loyalty points, guest profile, next-visit code and the thank-you message. Runs once. */
    public function afterCheckout(Booking $booking): void
    {
        if ($booking->thankyou_sent_at) {
            return;
        }
        $booking->update(['thankyou_sent_at' => now()]);
        $guest = Guest::forBooking($booking);
        $guest->update(['name' => $booking->guest_name, 'stays' => $guest->stays + 1, 'last_stay_on' => today()]);

        $points = max(0, (int) Setting::get('points_per_night')) * $booking->nights() * max(1, $booking->quantity);
        if ($booking->facility->isNightly() && $points > 0) {
            $this->addPoints($guest, $points, 'إقامة '.$booking->code, $booking);
        }

        $percent = (int) Setting::get('next_visit_percent');
        $coupon = $percent > 0 ? Coupon::issue($booking->guest_phone, $percent, 'الزيارة القادمة') : null;

        try {
            $this->sms->template($booking, 'after_stay', [
                'الخصم' => $coupon?->percent, 'الكود' => $coupon?->code, 'النقاط' => $guest->fresh()->points,
            ]);
        } catch (Throwable $e) {
            report($e); // a failed SMS never blocks the check-out
        }
    }

    public function addPoints(Guest $guest, int $points, string $reason, ?Booking $booking = null, ?User $by = null): void
    {
        DB::transaction(function () use ($guest, $points, $reason, $booking, $by) {
            $guest->increment('points', $points);
            LoyaltyTransaction::create(['guest_id' => $guest->id, 'booking_id' => $booking?->id, 'points' => $points, 'reason' => $reason, 'user_id' => $by?->id]);
        });
    }

    /** Exchange points for a discount code or a free night, sent to the guest by SMS. */
    public function redeem(Guest $guest, string $reward, ?User $by = null): Coupon
    {
        $cost = (int) Setting::get($reward === 'free_night' ? 'points_for_free_night' : 'points_for_discount');
        if ($cost <= 0 || $guest->points < $cost) {
            throw ValidationException::withMessages(['reward' => "رصيد النقاط لا يكفي (المطلوب {$cost} نقطة)."]);
        }

        return DB::transaction(function () use ($guest, $reward, $cost, $by) {
            $guest = Guest::whereKey($guest->id)->lockForUpdate()->first();
            if ($guest->points < $cost) {
                throw ValidationException::withMessages(['reward' => 'رصيد النقاط لا يكفي.']);
            }
            $coupon = $reward === 'free_night'
                ? Coupon::issue($guest->phone, 0, 'استبدال نقاط', 'free_night', 180)
                : Coupon::issue($guest->phone, (int) Setting::get('points_discount_percent'), 'استبدال نقاط', 'percent', 180);
            $this->addPoints($guest, -$cost, 'استبدال: '.$coupon->label().' ('.$coupon->code.')', null, $by);
            $this->sms->send($guest->phone, 'points_redeemed', "{$guest->name}، تم استبدال {$cost} نقطة بـ{$coupon->label()} في "
                .config('hotel.name')." 🌸 الكود: {$coupon->code} صالح حتى {$coupon->expires_on->format('Y-m-d')}. احجز: "
                .rtrim((string) config('app.url'), '/').'/booking?coupon='.$coupon->code);

            return $coupon;
        });
    }

    // ---- Room service -------------------------------------------------------------------------

    /** @param array<int, array{name:string, qty:int, price:int}> $items */
    public function request(Booking $booking, string $type, array $items = [], ?string $notes = null): ServiceRequest
    {
        abort_unless($booking->isStaying(), 422, 'الطلبات متاحة أثناء الإقامة فقط.');
        $room = $booking->rooms()->first();
        $request = ServiceRequest::create([
            'booking_id' => $booking->id, 'room_id' => $room?->id, 'type' => $type, 'items' => $items ?: null,
            'total' => collect($items)->sum(fn ($i) => $i['price'] * $i['qty']), 'notes' => $notes,
        ]);
        $where = $room ? 'غرفة '.$room->number : $booking->facility->name;
        $this->alertStaff("🛎️ طلب جديد ({$where} · {$booking->guest_name}): ".$request->summary());

        return $request;
    }

    public function requestExtend(Booking $booking, int $nights): ServiceRequest
    {
        $price = $booking->facility->price * $booking->quantity;

        return $this->request($booking, 'extend', [['name' => 'ليلة إضافية', 'qty' => $nights, 'price' => $price]]);
    }

    public function requestLateCheckout(Booking $booking, string $until): ServiceRequest
    {
        return $this->request($booking, 'late_checkout', [['name' => 'مغادرة متأخرة حتى '.$until, 'qty' => 1, 'price' => (int) Setting::get('late_checkout_fee')]]);
    }

    /** Staff move a request along. Delivered food/extras go on the room bill; approved extensions move the departure date. */
    public function updateRequest(ServiceRequest $request, string $status, User $by, ?string $note = null): void
    {
        $booking = $request->booking;
        DB::transaction(function () use ($request, $status, $by, $note, $booking) {
            if ($status === 'delivered' && $request->type === 'extend') {
                $this->extend($booking, (int) ($request->items[0]['qty'] ?? 1));
            }
            $request->update(['status' => $status, 'handled_by' => $by->id, 'staff_note' => $note ?? $request->staff_note,
                'delivered_at' => $status === 'delivered' ? now() : $request->delivered_at]);
            if ($status === 'delivered' && $request->total > 0 && $booking
                && ! BookingCharge::where('service_request_id', $request->id)->exists()) {
                BookingCharge::create(['booking_id' => $booking->id, 'description' => $request->summary(), 'amount' => $request->total,
                    'service_request_id' => $request->id, 'user_id' => $by->id]);
            }
        });

        if ($booking && in_array($request->type, ['extend', 'late_checkout'], true) && in_array($status, ['delivered', 'rejected'], true)) {
            $text = $status === 'delivered'
                ? ($request->type === 'extend'
                    ? "{$booking->guest_name}، تم تمديد إقامتك حتى {$booking->fresh()->end_date->format('Y-m-d')} 🌸"
                    : "{$booking->guest_name}، تمت الموافقة على تأخير المغادرة: ".($request->items[0]['name'] ?? '').' 🌸')
                : "{$booking->guest_name}، نعتذر، لم نتمكن من تلبية طلب ".ServiceRequest::TYPES[$request->type].($note ? ": {$note}" : '.').' للتواصل: '.Setting::get('contact_phone');
            $this->sms->send($booking->guest_phone, 'service_'.$request->type, $text, $booking);
        }
    }

    /** Move the departure date if the same rooms are still free. */
    private function extend(Booking $booking, int $nights): void
    {
        $from = CarbonImmutable::parse($booking->end_date);
        $to = $from->addDays($nights);
        if ($this->availability->freeUnits($booking->facility, $from, $to, $booking->id) < $booking->quantity) {
            throw ValidationException::withMessages(['status' => 'لا يوجد توفر للتمديد في هذه الليالي.']);
        }
        $roomIds = $booking->rooms()->pluck('rooms.id');
        $busy = DB::table('booking_room')->join('bookings', 'bookings.id', '=', 'booking_room.booking_id')
            ->whereIn('booking_room.room_id', $roomIds)->where('bookings.id', '!=', $booking->id)
            ->whereIn('bookings.status', BookingStatus::holding())->whereNull('bookings.checked_out_at')
            ->where('bookings.start_date', '<', $to->toDateString())->where('bookings.end_date', '>', $from->toDateString())->exists();
        if ($busy) {
            throw ValidationException::withMessages(['status' => 'الغرفة محجوزة لضيف آخر بعد موعد المغادرة. انقل الضيف لغرفة أخرى أولاً.']);
        }
        $booking->update(['end_date' => $to, 'checkout_reminder_sent_at' => null]);
    }

    // ---- Review -------------------------------------------------------------------------------

    public function review(Booking $booking, int $rating, ?string $comment): Review
    {
        $review = Review::updateOrCreate(['booking_id' => $booking->id], ['rating' => $rating, 'comment' => $comment]);
        if ($rating <= 3) {
            $this->alertStaff("⚠️ تقييم منخفض ({$rating}/5) من {$booking->guest_name} - حجز {$booking->code}: ".($comment ?: 'بدون تعليق'));
        }

        return $review;
    }

    // ---- Scheduled ----------------------------------------------------------------------------

    /** "We miss you" code for guests who have not stayed for a while (once per absence). */
    public function sendWinback(): int
    {
        $percent = (int) Setting::get('winback_percent');
        $days = max(30, (int) Setting::get('winback_days'));
        if ($percent <= 0 || ! Templates::enabled('winback')) {
            return 0;
        }
        $guests = Guest::where('marketing_opt_out', false)->whereDate('last_stay_on', '<=', today()->subDays($days))
            ->where(fn ($q) => $q->whereNull('winback_sent_at')->orWhereColumn('winback_sent_at', '<', 'last_stay_on'))
            ->limit(50)->get();
        foreach ($guests as $guest) {
            $coupon = Coupon::issue($guest->phone, $percent, 'اشتقنا لك');
            $this->sms->send($guest->phone, 'winback', Templates::render('winback', [
                'الاسم' => $guest->name, 'الخصم' => $coupon->percent, 'الكود' => $coupon->code, 'صلاحية_الكود' => $coupon->expires_on->format('Y-m-d'),
                'رابط_الحجز' => rtrim((string) config('app.url'), '/').'/booking?coupon='.$coupon->code,
            ]));
            $guest->update(['winback_sent_at' => now()]);
        }

        return $guests->count();
    }

    /** Marketing: sends the next batch of each running campaign (about 50 a minute). */
    public function sendCampaigns(int $batch = 50): int
    {
        $sent = 0;
        foreach (Campaign::where('status', 'sending')->get() as $campaign) {
            $guests = Guest::where('marketing_opt_out', false)->where('id', '>', $campaign->last_guest_id)->orderBy('id')->limit($batch)->get();
            foreach ($guests as $guest) {
                $this->sms->send($guest->phone, 'marketing', str_replace('{الاسم}', $guest->name, $campaign->body));
                $campaign->update(['sent' => $campaign->sent + 1, 'last_guest_id' => $guest->id]);
                $sent++;
            }
            if ($guests->count() < $batch) {
                $campaign->update(['status' => 'done']);
            }
        }

        return $sent;
    }

    /** ID photos are deleted some days after the guest leaves. */
    public function purgeIdFiles(): int
    {
        $old = Booking::whereNotNull('id_file')->where(fn ($q) => $q
            ->where('checked_out_at', '<=', now()->subDays((int) Setting::get('id_keep_days')))
            ->orWhereIn('status', [BookingStatus::Cancelled, BookingStatus::Expired]))->get();
        foreach ($old as $booking) {
            Storage::disk('local')->delete($booking->id_file);
            $booking->update(['id_file' => null]);
        }

        return $old->count();
    }

    /** Message to the staff phone (SMS or WhatsApp, as chosen in «الربط»). */
    public function alertStaff(string $text): void
    {
        $phone = Setting::get('staff_alert_phone');
        if (blank($phone)) {
            return;
        }
        try {
            $this->sms->send($phone, 'staff_alert', $text);
        } catch (Throwable $e) {
            report($e);
        }
    }
}
