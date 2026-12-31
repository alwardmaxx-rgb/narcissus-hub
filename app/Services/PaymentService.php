<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\User;
use App\Models\Wallet;
use App\Services\Sms\SmsService;
use App\Services\Wallets\WalletRegistry;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    public function __construct(
        private WalletRegistry $wallets,
        private BookingService $bookings,
        private SmsService $sms,
    ) {}

    /** Guest submits the transaction number of a wallet transfer. */
    public function submit(Booking $booking, Wallet $wallet, array $data): Payment
    {
        if (! in_array($booking->status, [BookingStatus::PendingPayment, BookingStatus::UnderReview], true)) {
            throw ValidationException::withMessages(['booking' => 'هذا الحجز لا يقبل دفعات الآن.']);
        }
        if ($booking->status === BookingStatus::PendingPayment && $booking->hold_expires_at?->isPast()) {
            throw ValidationException::withMessages(['booking' => 'انتهت مهلة الدفع لهذا الحجز.']);
        }

        $ref = trim($data['transaction_ref']);
        if (Payment::where('wallet_id', $wallet->id)->where('transaction_ref', $ref)->exists()) {
            throw ValidationException::withMessages(['transaction_ref' => 'رقم العملية هذا مستخدم من قبل.']);
        }

        $payment = Payment::create([
            'booking_id' => $booking->id,
            'wallet_id' => $wallet->id,
            'transaction_ref' => $ref,
            'payer_phone' => $data['payer_phone'] ?? null,
            'amount' => (int) $data['amount'],
        ]);

        $result = $this->wallets->for($wallet)->checkTransaction($payment);

        match ($result->outcome) {
            'verified' => $this->applyVerified($payment, $result->amount, 'api', null, $result->raw),
            'rejected' => $this->applyRejected($payment, $result->reason, null, $result->raw),
            default => $booking->update(['status' => BookingStatus::UnderReview]),
        };

        return $payment->fresh();
    }

    /** Accountant confirms a transfer after matching it with the wallet statement. */
    public function approve(Payment $payment, User $reviewer, ?int $actualAmount = null): void
    {
        $this->ensureOpen($payment);
        $this->applyVerified($payment, $actualAmount ?? $payment->amount, 'manual', $reviewer);
    }

    /** What the reviewer reads after approving a transfer. */
    public static function approvedMessage(Payment $payment): string
    {
        $booking = $payment->booking()->first();

        return "تم تأكيد الدفعة للحجز {$booking->code}."
            .($booking->status === BookingStatus::AwaitingConfirmation ? ' الحجز الآن بانتظار تأكيد الاستقبال أو الإدارة.' : '');
    }

    /** Cash received at reception: recorded as verified by the staff member who took it. */
    public function recordCash(Booking $booking, int $amount, User $staff): Payment
    {
        if (! in_array($booking->status, [BookingStatus::PendingPayment, BookingStatus::UnderReview, BookingStatus::AwaitingConfirmation, BookingStatus::Confirmed], true)) {
            throw ValidationException::withMessages(['amount' => 'هذا الحجز لا يقبل دفعات.']);
        }
        if ($amount > $booking->remaining()) {
            throw ValidationException::withMessages(['amount' => 'المبلغ أكبر من المتبقي على الحجز ('.number_format($booking->remaining()).' ريال).']);
        }

        $payment = Payment::create([
            'booking_id' => $booking->id,
            'wallet_id' => null,
            'transaction_ref' => 'CASH-'.now()->format('YmdHis').'-'.$booking->id,
            'amount' => $amount,
            'method' => 'cash',
        ]);
        $this->applyVerified($payment, $amount, 'cash', $staff);

        return $payment->fresh();
    }

    public function reject(Payment $payment, User $reviewer, string $reason): void
    {
        $this->ensureOpen($payment);
        $this->applyRejected($payment, $reason, $reviewer);
    }

    private function applyVerified(Payment $payment, int $amount, string $method, ?User $reviewer, array $raw = []): void
    {
        DB::transaction(function () use ($payment, $amount, $method, $reviewer, $raw) {
            $payment->update([
                'status' => 'verified', 'amount' => $amount, 'method' => $method,
                'reviewed_by' => $reviewer?->id, 'reviewed_at' => now(), 'gateway_response' => $raw ?: null,
            ]);
            $booking = $payment->booking()->lockForUpdate()->first();
            $booking->update(['amount_paid' => $booking->amount_paid + $amount]);
        });

        $booking = $payment->booking->fresh();
        if (! in_array($booking->status, [BookingStatus::PendingPayment, BookingStatus::UnderReview], true)) {
            return; // Already confirmed or waiting for staff, or cancelled: the money is recorded, the status stays.
        }
        if ($booking->amount_paid >= $booking->amount_due_now) {
            if (Setting::autoConfirm()) {
                $this->bookings->confirm($booking);
            } else {
                $booking->update(['status' => BookingStatus::AwaitingConfirmation, 'hold_expires_at' => null]);
            }
        } elseif (! $booking->payments()->where('status', 'submitted')->exists()) {
            // Partial payment: guest can send the rest before the hold expires.
            $booking->update(['status' => BookingStatus::PendingPayment]);
        }
    }

    private function applyRejected(Payment $payment, string $reason, ?User $reviewer, array $raw = []): void
    {
        $payment->update([
            'status' => 'rejected', 'reject_reason' => $reason,
            'reviewed_by' => $reviewer?->id, 'reviewed_at' => now(), 'gateway_response' => $raw ?: null,
        ]);

        $booking = $payment->booking->fresh();
        if ($booking->status === BookingStatus::UnderReview && ! $booking->payments()->where('status', 'submitted')->exists()) {
            // Give the guest a fresh window to pay correctly.
            $booking->update(['status' => BookingStatus::PendingPayment, 'hold_expires_at' => now()->addMinutes(config('hotel.hold_minutes'))]);
        }
        $this->sms->paymentRejected($booking, $reason);
    }

    private function ensureOpen(Payment $payment): void
    {
        if ($payment->status !== 'submitted') {
            throw ValidationException::withMessages(['payment' => 'تمت مراجعة هذه الدفعة من قبل.']);
        }
    }
}
