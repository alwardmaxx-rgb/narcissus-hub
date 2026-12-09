<?php

namespace App\Services\Sms;

use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * SMS.to (https://sms.to) — international gateway with Yemen coverage, a REST API and free trial credit,
 * so the whole flow can be tested end to end before a local Yemeni provider is contracted.
 * Docs: POST https://api.sms.to/sms/send, header "Authorization: Bearer <API key>".
 */
class SmsToGateway implements SmsGateway
{
    public function __construct(private array $config) {}

    public function send(string $to, string $body): array
    {
        if (blank($this->config['api_key'] ?? null)) {
            return ['ok' => false, 'response' => 'SMSTO_API_KEY غير مضبوط في .env'];
        }

        try {
            $response = Http::timeout(15)
                ->withToken($this->config['api_key'])
                ->acceptJson()
                ->post($this->config['url'], array_filter([
                    'to' => '+'.ltrim($to, '+'),
                    'message' => $body,
                    'sender_id' => $this->config['sender'] ?: null,
                    'callback_url' => $this->config['callback_url'] ?: null,
                ]));

            // A queued message comes back as {"success": true, "message_id": "...", ...}.
            $ok = $response->successful() && $response->json('success') !== false;

            return ['ok' => $ok, 'response' => mb_substr($response->body(), 0, 1000)];
        } catch (Throwable $e) {
            return ['ok' => false, 'response' => $e->getMessage()];
        }
    }
}
