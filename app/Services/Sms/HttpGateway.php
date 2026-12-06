<?php

namespace App\Services\Sms;

use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Generic HTTP driver for Yemeni bulk SMS providers.
 * Most local providers take a GET/POST with user, password, sender, number and message.
 * Field names are configured in config/sms.php so a new provider needs no code change.
 */
class HttpGateway implements SmsGateway
{
    public function __construct(private array $config) {}

    public function send(string $to, string $body): array
    {
        $f = $this->config['fields'];
        $params = array_filter([
            $f['username'] => $this->config['username'],
            $f['password'] => $this->config['password'],
            $f['sender'] => $this->config['sender'],
            $f['to'] => $to,
            $f['message'] => $body,
        ], fn ($v, $k) => $k !== '' && $v !== null, ARRAY_FILTER_USE_BOTH);

        try {
            $request = Http::timeout(15)->withHeaders($this->config['headers'] ?? []);
            $response = strtoupper($this->config['method']) === 'GET'
                ? $request->get($this->config['url'], $params)
                : $request->asForm()->post($this->config['url'], $params);

            $ok = $response->successful()
                && ($this->config['success_contains'] === null || str_contains($response->body(), $this->config['success_contains']));

            return ['ok' => $ok, 'response' => mb_substr($response->body(), 0, 1000)];
        } catch (Throwable $e) {
            return ['ok' => false, 'response' => $e->getMessage()];
        }
    }
}
