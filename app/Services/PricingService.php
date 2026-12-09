<?php

namespace App\Services;

use App\Models\Facility;
use Carbon\CarbonInterface;

class PricingService
{
    /** @return array{subtotal:int, discount:int, total:int, due_now:int, units:int} */
    public function quote(Facility $facility, CarbonInterface $start, CarbonInterface $end, int $quantity, int $guests, int $discountPercent = 0, int $freeNights = 0): array
    {
        $periods = match ($facility->price_unit) {
            'night' => max(1, (int) $start->diffInDays($end)),
            'day' => (int) $start->diffInDays($end) + 1,
            'person' => $guests * ((int) $start->diffInDays($end) + 1),
            default => 1,
        };

        $subtotal = $facility->price * $periods * $quantity;
        $discount = (int) floor($subtotal * max(0, min(100, $discountPercent)) / 100);
        // Loyalty "free night": one night of one unit costs nothing.
        if ($freeNights > 0 && $facility->price_unit === 'night') {
            $discount = min($subtotal, $discount + $facility->price * min($freeNights, $periods));
        }
        $total = $subtotal - $discount;
        $dueNow = (int) ceil($total * $facility->deposit_percent / 100);

        return ['subtotal' => $subtotal, 'discount' => $discount, 'total' => $total, 'due_now' => $dueNow, 'units' => $periods];
    }
}
