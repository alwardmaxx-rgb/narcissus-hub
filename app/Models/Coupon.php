<?php

namespace App\Models;

use App\Services\Sms\SmsService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Coupon extends Model
{
    protected $fillable = ['kind', 'reason', 'code', 'occasion_id', 'phone', 'percent', 'expires_on', 'booking_id', 'used_at'];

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

    /** A new personal code that is easy to read out (no 0/O, 1/I/L). */
    public static function newCode(): string
    {
        do {
            $code = 'NR'.strtoupper(\Illuminate\Support\Str::random(6));
            $code = strtr($code, ['0' => '7', 'O' => 'K', 'I' => 'M', 'L' => 'P', '1' => '9']);
        } while (static::where('code', $code)->exists());

        return $code;
    }

    /** Personal code for one phone number. */
    public static function issue(string $phone, int $percent, string $reason, string $kind = 'percent', ?int $days = null): self
    {
        return static::create([
            'code' => static::newCode(), 'kind' => $kind, 'reason' => $reason,
            'phone' => SmsService::normalizePhone($phone), 'percent' => $kind === 'free_night' ? 0 : max(1, min(90, $percent)),
            'expires_on' => today()->addDays($days ?? max(1, (int) Setting::get('coupon_days'))),
        ]);
    }

    public function freeNights(): int
    {
        return $this->kind === 'free_night' ? 1 : 0;
    }

    public function label(): string
    {
        return $this->kind === 'free_night' ? 'ليلة مجانية' : "خصم {$this->percent}%";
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
