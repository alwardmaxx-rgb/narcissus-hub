<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Throwable;

/** Key/value settings the admin edits from /admin/website. */
class Setting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['key', 'value'];

    public const DEFAULTS = [
        'online_booking' => '1',
        'staff_sms' => '0',
        'occasions_enabled' => '1',
        'anniversary_percent' => '20',
        'coupon_days' => '60',
        'announcement_enabled' => '0',
        'announcement_text' => '',
        'announcement_link' => '',
        'booking_notice' => '',
        'contact_phone' => '778880838',
        'whatsapp' => '967778880838',
    ];

    public static function all_values(): array
    {
        try {
            $stored = Cache::rememberForever('settings', fn () => static::query()->pluck('value', 'key')->all());
        } catch (Throwable) {
            $stored = []; // before migrations run
        }

        return array_merge(self::DEFAULTS, $stored);
    }

    public static function get(string $key): ?string
    {
        return self::all_values()[$key] ?? null;
    }

    public static function put(array $values): void
    {
        foreach ($values as $key => $value) {
            static::updateOrCreate(['key' => $key], ['value' => $value]);
        }
        Cache::forget('settings');
    }

    public static function onlineBooking(): bool
    {
        return self::get('online_booking') === '1';
    }
}
