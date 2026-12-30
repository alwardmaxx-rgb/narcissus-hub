<?php

namespace App\Services\Sms;

use App\Models\Booking;
use App\Models\SmsMessage;
use App\Models\Wallet;

class SmsService
{
    public function __construct(private SmsGateway $gateway) {}

    public static function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone);
        $digits = preg_replace('/^(00)?967/', '', $digits);
        $digits = ltrim($digits, '0');

        return config('sms.country_code').$digits;
    }

    public function send(string $to, string $event, string $body, ?Booking $booking = null): SmsMessage
    {
        $message = SmsMessage::create([
            'booking_id' => $booking?->id,
            'to' => self::normalizePhone($to),
            'event' => $event,
            'body' => $body,
        ]);

        $result = $this->gateway->send($message->to, $body);
        $message->update(['status' => $result['ok'] ? 'sent' : 'failed', 'provider_response' => $result['response']]);

        return $message;
    }

    /** Common fields of a booking for the templates. */
    public static function bookingVars(Booking $booking): array
    {
        $booking->loadMissing('facility', 'rooms');

        return [
            'الاسم' => $booking->guest_name,
            'رقم_الحجز' => $booking->code,
            'المرفق' => $booking->facility->name,
            'الوصول' => $booking->start_date->format('Y-m-d'),
            'المغادرة' => $booking->end_date->format('Y-m-d'),
            'الغرفة' => $booking->rooms->pluck('number')->implode('، ') ?: '—',
            'المتبقي' => number_format($booking->remaining()),
            'رابط_الخدمات' => $booking->guestUrl(),
            'رابط_الدخول_المسبق' => $booking->guestUrl('precheckin'),
            'رابط_التقييم' => $booking->guestUrl('review'),
        ];
    }

    /** Send a template if it is switched on. */
    public function template(Booking $booking, string $key, array $vars = [], ?string $event = null): ?SmsMessage
    {
        if (! Templates::enabled($key)) {
            return null;
        }

        return $this->send($booking->guest_phone, $event ?? $key, Templates::render($key, $vars + self::bookingVars($booking)), $booking);
    }

    public function paymentRequest(Booking $booking): ?SmsMessage
    {
        $wallets = Wallet::where('active', true)->get()
            ->map(fn ($w) => "{$w->name}: {$w->merchant_number}")->implode("\n");

        return $this->template($booking, 'payment_request', [
            'المهلة' => $booking->hold_expires_at?->format('H:i'),
            'المبلغ' => number_format($booking->amount_due_now),
            'المحافظ' => $wallets,
        ]);
    }

    public function paymentConfirmed(Booking $booking): ?SmsMessage
    {
        return $this->template($booking, 'confirmed', [], 'confirmed');
    }

    public function paymentRejected(Booking $booking, string $reason): ?SmsMessage
    {
        return $this->template($booking, 'payment_rejected', ['السبب' => $reason]);
    }

    public function holdExpired(Booking $booking): ?SmsMessage
    {
        return $this->template($booking, 'expired');
    }

    public function arrivalReminder(Booking $booking): ?SmsMessage
    {
        return $this->template($booking, 'arrival', [], 'arrival_reminder');
    }

    public function checkoutReminder(Booking $booking): ?SmsMessage
    {
        return $this->template($booking, 'checkout_morning', [], 'checkout_reminder');
    }

    public function checkedIn(Booking $booking): ?SmsMessage
    {
        return $this->template($booking, 'checkin');
    }
}
