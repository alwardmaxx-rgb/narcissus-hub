<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Coupon;
use App\Models\Occasion;
use App\Models\Facility;
use App\Services\Sms\SmsService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BookingService
{
    public function __construct(
        private AvailabilityService $availability,
        private PricingService $pricing,
        private SmsService $sms,
        private HousekeepingService $housekeeping,
    ) {}

    /**
     * Create a booking that holds its units until payment or expiry.
     * Staff bookings pass source/created_by, and notify=false when they settle payment on the spot.
     */
    public function hold(Facility $facility, array $data, bool $notify = true): Booking
    {
        $start = CarbonImmutable::parse($data['start_date'])->startOfDay();
        $end = $facility->isNightly()
            ? CarbonImmutable::parse($data['end_date'])->startOfDay()
            : CarbonImmutable::parse($data['end_date'] ?? $data['start_date'])->startOfDay();
        $quantity = (int) ($data['quantity'] ?? 1);
        $guests = (int) ($data['guests'] ?? 1);

        if ($facility->isNightly() && $end->lte($start)) {
            throw ValidationException::withMessages(['end_date' => 'تاريخ المغادرة يجب أن يكون بعد تاريخ الوصول.']);
        }
        if ($end->lt($start)) {
            throw ValidationException::withMessages(['end_date' => 'تاريخ النهاية قبل تاريخ البداية.']);
        }
        if ($facility->max_guests && $guests > $facility->max_guests * $quantity) {
            throw ValidationException::withMessages(['guests' => 'عدد الأشخاص أكبر من السعة المتاحة.']);
        }

        $booking = DB::transaction(function () use ($facility, $data, $start, $end, $quantity, $guests) {
            // Lock the facility row so two guests cannot take the last unit at the same moment.
            Facility::whereKey($facility->id)->lockForUpdate()->first();

            if ($this->availability->freeUnits($facility, $start, $end) < $quantity) {
                throw ValidationException::withMessages(['start_date' => 'عذراً، لا يوجد توفر في هذه التواريخ.']);
            }

            // A gift code (anniversary discount) only works for the guest's own phone number, once.
            $coupon = null;
            if (filled($data['coupon_code'] ?? null)) {
                $coupon = Coupon::usable($data['coupon_code'], $data['guest_phone'])
                    ?? throw ValidationException::withMessages(['coupon_code' => 'كود الخصم غير صالح أو منتهي أو لرقم جوال آخر.']);
                $coupon = Coupon::whereKey($coupon->id)->whereNull('used_at')->lockForUpdate()->first()
                    ?? throw ValidationException::withMessages(['coupon_code' => 'كود الخصم مستخدم من قبل.']);
            }

            $quote = $this->pricing->quote($facility, $start, $end, $quantity, $guests, $coupon?->percent ?? 0, $coupon?->freeNights() ?? 0);

            $booking = Booking::create([
                'code' => $this->newCode(),
                'source' => $data['source'] ?? 'website',
                'created_by' => $data['created_by'] ?? null,
                'facility_id' => $facility->id,
                'guest_name' => $data['guest_name'],
                'guest_phone' => $data['guest_phone'],
                'start_date' => $start,
                'end_date' => $end,
                'quantity' => $quantity,
                'guests' => $guests,
                'total' => $quote['total'],
                'discount' => $quote['discount'],
                'coupon_id' => $coupon?->id,
                'amount_due_now' => $quote['due_now'],
                'status' => BookingStatus::PendingPayment,
                'hold_expires_at' => now()->addMinutes(config('hotel.hold_minutes')),
                'notes' => $data['notes'] ?? null,
            ]);
            $coupon?->update(['used_at' => now(), 'booking_id' => $booking->id]);

            return $booking;
        });
        foreach (['wedding' => 'wedding_date', 'birthday' => 'birthday'] as $type => $field) {
            if (filled($data[$field] ?? null)) {
                Occasion::updateOrCreate(
                    ['phone' => \App\Services\Sms\SmsService::normalizePhone($booking->guest_phone), 'type' => $type],
                    ['guest_name' => $booking->guest_name, 'date' => $data[$field], 'booking_id' => $booking->id, 'active' => true],
                );
            }
        }

        if ($notify) {
            $this->sms->paymentRequest($booking);
        }

        return $booking;
    }

    public function confirm(Booking $booking): void
    {
        $booking->update(['status' => BookingStatus::Confirmed, 'confirmed_at' => now(), 'hold_expires_at' => null]);
        $this->housekeeping->onConfirmed($booking);
        $this->sms->paymentConfirmed($booking->fresh('facility'));
    }

    /** Release unpaid holds whose time ran out. Bookings under review are left for the accountant. */
    public function expireHolds(): int
    {
        $expired = Booking::where('status', BookingStatus::PendingPayment)
            ->where('hold_expires_at', '<', now())
            ->get();

        foreach ($expired as $booking) {
            $booking->update(['status' => BookingStatus::Expired]);
            $this->releaseCoupon($booking);
            $this->sms->holdExpired($booking);
        }

        return $expired->count();
    }

    /** A gift code goes back to the guest when the booking that used it does not happen. */
    public function releaseCoupon(Booking $booking): void
    {
        if ($booking->coupon_id) {
            Coupon::whereKey($booking->coupon_id)->where('booking_id', $booking->id)->update(['used_at' => null, 'booking_id' => null]);
        }
    }

    private function newCode(): string
    {
        do {
            $code = 'NR'.strtoupper(Str::random(6));
        } while (Booking::where('code', $code)->exists());

        return $code;
    }
}
