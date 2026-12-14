<?php

namespace App\Services\Sms;

use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * WhatsApp Business Cloud API (Meta). POST https://graph.facebook.com/{version}/{phone-number-id}/messages
 * Note: Meta only delivers free-text messages to a guest who wrote to the hotel in the last 24 hours;
 * outside that window it needs an approved template. Failures are logged in /admin/sms with Meta's answer.
 */
class WhatsAppGateway implements SmsGateway
{
    public function __construct(private array $config) {}

    public function send(string $to, string $body): array
    {
        if (blank($this->config['phone_id'] ?? null) || blank($this->config['token'] ?? null)) {
            return ['ok' => false, 'response' => 'بيانات واتساب غير مكتملة في صفحة الربط'];
        }
        try {
            $response = Http::timeout(15)->withToken($this->config['token'])->acceptJson()
                ->post("https://graph.facebook.com/{$this->config['version']}/{$this->config['phone_id']}/messages", [
                    'messaging_product' => 'whatsapp',
                    'to' => ltrim($to, '+'),
                    'type' => 'text',
                    'text' => ['body' => $body, 'preview_url' => true],
                ]);

            return ['ok' => $response->successful() && $response->json('messages.0.id'), 'response' => mb_substr($response->body(), 0, 1000)];
        } catch (Throwable $e) {
            return ['ok' => false, 'response' => $e->getMessage()];
        }
    }
}
