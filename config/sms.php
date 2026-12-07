<?php

return [
    // log (development, nothing is sent) | smsto (SMS.to) | http (any provider with a simple HTTP API)
    'driver' => env('SMS_DRIVER', 'log'),

    'smsto' => [
        'url' => env('SMSTO_URL', 'https://api.sms.to/sms/send'),
        'api_key' => env('SMSTO_API_KEY'),
        // Sender name: at most 11 Latin letters/digits. Must be approved by the provider for Yemen.
        'sender' => env('SMS_SENDER', 'NARCISS'),
        'callback_url' => env('SMSTO_CALLBACK_URL'),
    ],

    'http' => [
        'url' => env('SMS_URL'),
        'method' => env('SMS_METHOD', 'POST'),
        'username' => env('SMS_USERNAME'),
        'password' => env('SMS_PASSWORD'),
        'sender' => env('SMS_SENDER', 'NARCISS'),
        // Text the provider returns on success; null = any 2xx response counts as sent.
        'success_contains' => env('SMS_SUCCESS_CONTAINS'),
        'fields' => [
            'username' => env('SMS_FIELD_USERNAME', 'username'),
            'password' => env('SMS_FIELD_PASSWORD', 'password'),
            'sender' => env('SMS_FIELD_SENDER', 'sender'),
            'to' => env('SMS_FIELD_TO', 'to'),
            'message' => env('SMS_FIELD_MESSAGE', 'message'),
        ],
    ],

    // Yemeni mobile numbers: 9 digits starting with 7, sent as 967XXXXXXXXX.
    'country_code' => '967',
];
