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

    public function paymentRequest(Booking $booking): SmsMessage
    {
        $wallets = Wallet::where('active', true)->get()
            ->map(fn ($w) => "{$w->name}: {$w->merchant_number}")->implode("\n");
        $deadline = $booking->hold_expires_at?->format('H:i');

        return $this->send($booking->guest_phone, 'payment_request',
            "مرحباً {$booking->guest_name}، حجزك رقم {$booking->code} في ".config('hotel.name')." محجوز مؤقتاً حتى {$deadline}.\n"
            .'المطلوب: '.number_format($booking->amount_due_now)." ريال إلى:\n{$wallets}\n"
            .'ثم أدخل رقم العملية في صفحة الحجز.', $booking);
    }

    public function paymentConfirmed(Booking $booking): SmsMessage
    {
        $remaining = $booking->remaining();
        $extra = $remaining > 0 ? ' المتبقي عند الوصول: '.number_format($remaining).' ريال.' : '';

        return $this->send($booking->guest_phone, 'confirmed',
            "أهلاً بك {$booking->guest_name}! تم تأكيد حجزك {$booking->code} ({$booking->facility->name}) "
            ."بتاريخ {$booking->start_date->format('Y-m-d')}. المدفوع: ".number_format($booking->amount_paid)." ريال.{$extra}", $booking);
    }

    public function paymentRejected(Booking $booking, string $reason): SmsMessage
    {
        return $this->send($booking->guest_phone, 'payment_rejected',
            "عذراً، لم نتمكن من تأكيد الدفع لحجزك {$booking->code}: {$reason}. للتواصل: ".\App\Models\Setting::get('contact_phone'), $booking);
    }

    public function holdExpired(Booking $booking): SmsMessage
    {
        return $this->send($booking->guest_phone, 'expired',
            "انتهت مهلة الدفع لحجزك {$booking->code} وتم إلغاؤه. يمكنك الحجز من جديد عبر الموقع.", $booking);
    }

    public function arrivalReminder(Booking $booking): SmsMessage
    {
        $remaining = $booking->remaining();
        $extra = $remaining > 0 ? ' المتبقي: '.number_format($remaining).' ريال.' : '';

        return $this->send($booking->guest_phone, 'arrival_reminder',
            'تذكير: موعدك في '.config('hotel.name')." يوم {$booking->start_date->format('Y-m-d')} "
            .'(تسجيل الدخول من '.config('hotel.checkin_time')."). حجز رقم {$booking->code}.{$extra}", $booking);
    }

    public function checkoutReminder(Booking $booking): SmsMessage
    {
        return $this->send($booking->guest_phone, 'checkout_reminder',
            "صباح الخير {$booking->guest_name}، نذكّرك بأن موعد الخروج اليوم الساعة ".config('hotel.checkout_time')
            .'. شكراً لاختيارك '.config('hotel.name').'.', $booking);
    }
}
