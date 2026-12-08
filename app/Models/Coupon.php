<?php

namespace App\Models;

use App\Services\Sms\SmsService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Coupon extends Model
{
    protected $fillable = ['code', 'occasion_id', 'phone', 'percent', 'expires_on', 'booking_id', 'used_at'];

    protected function casts(): array
    {
        return ['expires_on' => 'date', 'used_at' => 'datetime', 'percent' => 'integer'];
    }

    public function occasion(): BelongsTo
    {
        return $this->belongsTo(Occasion::class);
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /** The coupon if the code is valid today for this phone number, else null. */
    public static function usable(?string $code, ?string $phone): ?self
    {
        if (blank($code)) {
            return null;
        }
        $coupon = static::where('code', strtoupper(trim($code)))->whereNull('used_at')->whereDate('expires_on', '>=', today())->first();
        if (! $coupon) {
            return null;
        }
        if ($coupon->phone && (blank($phone) || SmsService::normalizePhone($phone) !== $coupon->phone)) {
            return null;
        }

        return $coupon;
    }
}
