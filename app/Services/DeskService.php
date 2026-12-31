<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Facility;
use App\Models\Setting;
use App\Models\User;
use App\Services\Sms\SmsService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** What the front desk does with a booking. Shared by the office panel and the staff app. */
class DeskService
{
    /** Fields of a booking taken by phone or at the desk. */
    public const RULES = [
        'facility_id' => 'required|exists:facilities,id',
        'start_date' => 'required|date|after_or_equal:today',
        'end_date' => 'nullable|date|after_or_equal:start_date',
        'quantity' => 'required|integer|min:1|max:50',
        'guests' => 'required|integer|min:1|max:1000',
        'guest_name' => 'required|string|max:120',
        'notes' => 'nullable|string|max:1000',
        'source' => 'required|in:phone,walkin',
        // hold = guest pays by wallet later (gets the payment SMS) · cash = paid now at the desk · arrival = confirmed, pays on arrival
        'payment_mode' => 'required|in:hold,cash,arrival',
        'cash_amount' => 'required_if:payment_mode,cash|nullable|integer|min:1',
        'coupon_code' => 'nullable|string|max:20',
        'wedding_date' => 'nullable|date|after:1950-01-01|before:+1 year',
        'birthday' => 'nullable|date|after:1920-01-01|before:today',
    ];

    public const PHONE_RULES = ['required', 'string', 'regex:/^(\+?967|00967)?0?7\d{8}$/'];

    public const MESSAGES = ['guest_phone.regex' => 'أدخل رقم جوال يمني صحيح يبدأ بـ 7.', 'cash_amount.required_if' => 'أدخل المبلغ المستلم نقداً.'];

    public const ROOM_MESSAGES = ['rooms.*.in' => 'هذه الغرفة محجوزة لضيف آخر في نفس الفترة.', 'rooms.max' => 'عدد الغرف أكبر من عدد الوحدات في الحجز.'];

    public const BOOKED = [
        'hold' => 'تم الحجز المؤقت وأُرسلت للزائر رسالة بأرقام المحافظ.',
        'cash' => 'تم الحجز وتسجيل الدفعة النقدية وتأكيده.',
        'arrival' => 'تم تأكيد الحجز، والدفع عند الوصول.',
    ];

    public function __construct(
        private BookingService $bookings,
        private PaymentService $payments,
        private HousekeepingService $housekeeping,
        private SmsService $sms,
    ) {}

    public static function cleanPhone(mixed $phone): string
    {
        return preg_replace('/[\s\-()]/', '', (string) $phone);
    }

    /** @param array<string, mixed> $data validated with RULES */
    public function book(array $data, User $staff): Booking
    {
        $facility = Facility::where('active', true)->findOrFail($data['facility_id']);
        $data['end_date'] ??= $data['start_date'];
        if ($facility->isNightly() && $data['end_date'] <= $data['start_date']) {
            $data['end_date'] = CarbonImmutable::parse($data['start_date'])->addDay()->toDateString();
        }
        $data['created_by'] = $staff->id;
        $mode = $data['payment_mode'];

        $booking = DB::transaction(function () use ($facility, $data, $mode, $staff) {
            $booking = $this->bookings->hold($facility, $data, notify: $mode === 'hold');
            if ($mode === 'cash') {
                $this->payments->recordCash($booking, (int) $data['cash_amount'], $staff);
            }

            return $booking->fresh();
        });

        if ($mode === 'arrival' || ($mode === 'cash' && $booking->status !== BookingStatus::Confirmed)) {
            // Staff vouch for the guest: no wallet payment needed to keep the unit.
            $this->bookings->confirm($booking);
        }

        return $booking;
    }

    /** Staff confirm a booking themselves, whether or not it is paid. The guest gets the confirmation message. */
    public function confirm(Booking $booking): void
    {
        // Only one of two people pressing the button at the same moment gets through.
        $open = array_filter(BookingStatus::cases(), fn (BookingStatus $s): bool => $s->canConfirm());
        if (! Booking::whereKey($booking->id)->whereIn('status', $open)->update(['status' => BookingStatus::Confirmed])) {
            throw ValidationException::withMessages(['booking' => 'لا يمكن تأكيد هذا الحجز: حالته الآن «'.$booking->fresh()->status->label().'».']);
        }
        $this->bookings->confirm($booking->refresh());
    }

    public function cancel(Booking $booking, string $reason): void
    {
        $booking->update(['status' => BookingStatus::Cancelled, 'notes' => trim($booking->notes."\nإلغاء: ".$reason)]);
        $this->housekeeping->onCancelled($booking);
        $this->bookings->releaseCoupon($booking);
        $this->sms->send($booking->guest_phone, 'cancelled', "تم إلغاء حجزك {$booking->code}: {$reason}. للتواصل: ".Setting::get('contact_phone'), $booking);
    }

    /** @return array<string, mixed> only rooms free for the whole stay, or already held by this booking */
    public function roomRules(Booking $booking): array
    {
        $allowed = $this->housekeeping->freeRooms($booking)->pluck('id')->merge($booking->rooms()->pluck('rooms.id'));

        return ['rooms' => 'array|max:'.$booking->quantity, 'rooms.*' => ['integer', Rule::in($allowed->all())]];
    }

    /** @param list<int> $roomIds */
    public function assignRooms(Booking $booking, array $roomIds): void
    {
        $booking->rooms()->sync($roomIds);
        // Keep the prepare tasks pointing at the right rooms.
        $booking->tasks()->active()->where('type', 'prepare')->update(['status' => 'cancelled']);
        if ($booking->status === BookingStatus::Confirmed) {
            $booking->tasks()->where('type', 'prepare')->where('status', 'cancelled')->delete();
            $this->housekeeping->onConfirmed($booking->fresh());
        }
    }
}
