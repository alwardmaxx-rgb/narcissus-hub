<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Services\Sms\SmsService;
use Carbon\CarbonImmutable;

class ReminderService
{
    public function __construct(private SmsService $sms) {}

    public function sendDue(?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now();
        $arrivals = 0;
        $checkouts = 0;

        // Arrival reminder: bookings starting within the reminder window.
        $horizon = $now->addHours(config('hotel.arrival_reminder_hours'))->toDateString();
        Booking::where('status', BookingStatus::Confirmed)
            ->whereNull('arrival_reminder_sent_at')
            ->whereDate('start_date', '>', $now->toDateString())
            ->whereDate('start_date', '<=', $horizon)
            ->each(function (Booking $b) use (&$arrivals) {
                $this->sms->arrivalReminder($b);
                $b->update(['arrival_reminder_sent_at' => now()]);
                $arrivals++;
            });

        // Checkout reminder: overnight stays leaving today, after the configured morning time.
        if ($now->format('H:i') >= config('hotel.checkout_reminder_time')) {
            Booking::where('status', BookingStatus::Confirmed)
                ->whereNull('checkout_reminder_sent_at')
                ->whereDate('end_date', $now->toDateString())
                ->whereHas('facility', fn ($q) => $q->where('price_unit', 'night'))
                ->each(function (Booking $b) use (&$checkouts) {
                    $this->sms->checkoutReminder($b);
                    $b->update(['checkout_reminder_sent_at' => now()]);
                    $checkouts++;
                });
        }

        return ['arrivals' => $arrivals, 'checkouts' => $checkouts];
    }
}
