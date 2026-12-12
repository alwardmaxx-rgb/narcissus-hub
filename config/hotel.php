<?php

return [
    'name' => env('HOTEL_NAME', 'فندق نارسس'),
    'phone' => env('HOTEL_PHONE', ''),
    'website' => env('APP_URL'),
    // Minutes a website booking holds its unit while waiting for payment.
    'hold_minutes' => (int) env('BOOKING_HOLD_MINUTES', 30),
    'arrival_reminder_hours' => (int) env('ARRIVAL_REMINDER_HOURS', 24),
    'checkout_reminder_time' => env('CHECKOUT_REMINDER_TIME', '08:00'),
    'checkin_time' => env('CHECKIN_TIME', '14:00'),
    'checkout_time' => env('CHECKOUT_TIME', '12:00'),
    // Staff phones that get an SMS for every new guest food order (comma separated).
    'order_notify_phones' => array_values(array_filter(array_map('trim', explode(',', (string) env('ORDER_NOTIFY_PHONES', ''))))),
];
