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
        // manual = staff press «تأكيد الحجز» · auto = confirmed as soon as the payment is verified
        'booking_confirmation' => 'manual',
        'staff_sms' => '0',
        'occasions_enabled' => '1',
        'anniversary_percent' => '20',
        'coupon_days' => '60',
        'announcement_enabled' => '0',
        'announcement_text' => '',
        'announcement_link' => '',
        'booking_notice' => '',
        'contact_phone' => '778880838',
        // Messaging (set from /admin/integrations; empty = use .env)
        'msg_channel' => 'sms', // sms | whatsapp
        'sms_driver' => '',
        'sms_sender' => '',
        'smsto_api_key' => '',
        'sms_url' => '', 'sms_method' => 'POST', 'sms_username' => '', 'sms_password' => '', 'sms_success_contains' => '',
        'sms_field_username' => 'username', 'sms_field_password' => 'password', 'sms_field_sender' => 'sender', 'sms_field_to' => 'to', 'sms_field_message' => 'message',
        'wa_phone_id' => '', 'wa_token' => '', 'wa_api_version' => 'v21.0',
        'staff_alert_phone' => '', // gets room-service requests and low reviews
        // eZee (future)
        'ezee_enabled' => '0', 'ezee_api_url' => '', 'ezee_hotel_code' => '', 'ezee_auth_key' => '', 'ezee_push_bookings' => '0', 'ezee_last_test' => '',
        // Guest experience
        'wifi_password' => '',
        'map_link' => 'https://maps.app.goo.gl/NaFMHKAvknpw1thJ9',
        'google_review_url' => '',
        'next_visit_percent' => '10',
        'winback_percent' => '15',
        'winback_days' => '90',
        'points_per_night' => '10',
        'points_for_discount' => '50', 'points_discount_percent' => '10',
        'points_for_free_night' => '200',
        'late_checkout_fee' => '10000',
        'id_keep_days' => '30',
        'whatsapp' => '967778880838',
    ];

    /** Passwords and API keys: stored encrypted with APP_KEY, never shown back in full. */
    public const SECRETS = ['smsto_api_key', 'sms_password', 'wa_token', 'ezee_auth_key'];

    public static function all_values(): array
    {
        try {
            $stored = Cache::rememberForever('settings', fn () => static::query()->pluck('value', 'key')->all());
        } catch (Throwable) {
            $stored = []; // before migrations run
        }
        foreach (self::SECRETS as $key) {
            if (filled($stored[$key] ?? null)) {
                try {
                    $stored[$key] = \Illuminate\Support\Facades\Crypt::decryptString($stored[$key]);
                } catch (Throwable) {
                    $stored[$key] = null;
                }
            }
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
            if (in_array($key, self::SECRETS, true) && filled($value)) {
                $value = \Illuminate\Support\Facades\Crypt::encryptString($value);
            }
            static::updateOrCreate(['key' => $key], ['value' => $value]);
        }
        Cache::forget('settings');
    }

    public static function autoConfirm(): bool
    {
        return self::get('booking_confirmation') === 'auto';
    }

    public static function onlineBooking(): bool
    {
        return self::get('online_booking') === '1';
    }
}
