<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Facility;
use Carbon\CarbonInterface;

class AvailabilityService
{
    /** Units of a facility still free across the whole requested period. */
    public function freeUnits(Facility $facility, CarbonInterface $start, CarbonInterface $end, ?int $ignoreBookingId = null): int
    {
        $taken = Booking::query()
            ->where('facility_id', $facility->id)
            ->whereIn('status', BookingStatus::holding())
            ->when($ignoreBookingId, fn ($q) => $q->where('id', '!=', $ignoreBookingId))
            ->where(function ($q) use ($facility, $start, $end) {
                if ($facility->isNightly()) {
                    // [start, end) overlaps [b.start, b.end)
                    $q->where('start_date', '<', $end->toDateString())->where('end_date', '>', $start->toDateString());
                } else {
                    // day bookings occupy start..end inclusive
                    $q->where('start_date', '<=', $end->toDateString())->where('end_date', '>=', $start->toDateString());
                }
            })
            ->get(['start_date', 'end_date', 'quantity']);

        // Peak usage on any single day of the requested period.
        $peak = 0;
        $lastDay = $facility->isNightly() ? $end->copy()->subDay() : $end->copy();
        for ($day = $start->copy(); $day->lte($lastDay); $day = $day->addDay()) {
            $used = $taken->filter(function ($b) use ($facility, $day) {
                return $facility->isNightly()
                    ? $b->start_date->lte($day) && $b->end_date->gt($day)
                    : $b->start_date->lte($day) && $b->end_date->gte($day);
            })->sum('quantity');
            $peak = max($peak, $used);
        }

        return max(0, $facility->units - $peak);
    }
}
