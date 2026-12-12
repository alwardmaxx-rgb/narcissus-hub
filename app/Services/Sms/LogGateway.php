<?php

namespace App\Services\Sms;

use Illuminate\Support\Facades\Log;

/** Development driver: writes messages to the log instead of sending. */
class LogGateway implements SmsGateway
{
    public function send(string $to, string $body): array
    {
        Log::info("SMS to {$to}: {$body}");

        return ['ok' => true, 'response' => 'logged'];
    }
}
