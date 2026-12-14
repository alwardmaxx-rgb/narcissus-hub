<?php

namespace App\Models;

use App\Services\Sms\SmsService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A guest profile, one per phone number. */
class Guest extends Model
{
    protected $fillable = ['phone', 'name', 'points', 'stays', 'last_stay_on', 'winback_sent_at', 'marketing_opt_out'];

    protected function casts(): array
    {
        return ['last_stay_on' => 'date', 'winback_sent_at' => 'datetime', 'marketing_opt_out' => 'boolean', 'points' => 'integer'];
    }

    public static function forBooking(Booking $booking): self
    {
        return static::firstOrCreate(['phone' => SmsService::normalizePhone($booking->guest_phone)], ['name' => $booking->guest_name]);
    }

    public static function byPhone(string $phone): ?self
    {
        return static::where('phone', SmsService::normalizePhone($phone))->first();
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(LoyaltyTransaction::class)->latest('id');
    }
}
