<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Occasion extends Model
{
    public const TYPES = ['wedding' => 'ذكرى الزواج', 'birthday' => 'عيد الميلاد'];

    protected $fillable = ['type', 'guest_name', 'phone', 'date', 'booking_id', 'notes', 'active', 'reminded_before_year', 'reminded_day_year'];

    protected function casts(): array
    {
        return ['date' => 'date', 'active' => 'boolean'];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function coupons(): HasMany
    {
        return $this->hasMany(Coupon::class);
    }

    /** This year's (or next year's) date of the occasion. 29 Feb falls on 28 Feb in other years. */
    public function nextDate(?CarbonImmutable $from = null): CarbonImmutable
    {
        $from = ($from ?? CarbonImmutable::today())->startOfDay();
        $at = fn (int $year) => CarbonImmutable::create($year, $this->date->month, min($this->date->day, CarbonImmutable::create($year, $this->date->month, 1)->daysInMonth));
        $date = $at($from->year);

        return $date->lt($from) ? $at($from->year + 1) : $date;
    }

    public function years(?CarbonImmutable $on = null): int
    {
        return ($on ?? $this->nextDate())->year - $this->date->year;
    }
}
