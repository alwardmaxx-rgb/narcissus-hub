<?php

namespace App\Services\Sms;

use App\Models\Setting;

/** Picks the messaging provider: settings saved in /admin/integrations win, else .env. */
class GatewayFactory
{
    public static function make(?string $channel = null): SmsGateway
    {
        $s = Setting::all_values();
        if (($channel ?? $s['msg_channel']) === 'whatsapp') {
            return new WhatsAppGateway(['phone_id' => $s['wa_phone_id'], 'token' => $s['wa_token'], 'version' => $s['wa_api_version'] ?: 'v21.0']);
        }

        $driver = $s['sms_driver'] ?: config('sms.driver');
        $sender = $s['sms_sender'] ?: null;

        return match ($driver) {
            'smsto' => new SmsToGateway(array_merge(config('sms.smsto'), array_filter(['api_key' => $s['smsto_api_key'], 'sender' => $sender]))),
            'http' => new HttpGateway(self::http($s, $sender)),
            default => new LogGateway,
        };
    }

    private static function http(array $s, ?string $sender): array
    {
        if (blank($s['sms_url'])) {
            return config('sms.http'); // configured in .env
        }

        return [
            'url' => $s['sms_url'], 'method' => $s['sms_method'] ?: 'POST',
            'username' => $s['sms_username'], 'password' => $s['sms_password'],
            'sender' => $sender ?? config('sms.http.sender'),
            'success_contains' => $s['sms_success_contains'] ?: null,
            'fields' => [
                'username' => $s['sms_field_username'], 'password' => $s['sms_field_password'], 'sender' => $s['sms_field_sender'],
                'to' => $s['sms_field_to'], 'message' => $s['sms_field_message'],
            ],
        ];
    }
}
