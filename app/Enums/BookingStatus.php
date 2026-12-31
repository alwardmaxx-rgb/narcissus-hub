<?php

namespace App\Enums;

enum BookingStatus: string
{
    case PendingPayment = 'pending_payment';
    case UnderReview = 'under_review';
    case AwaitingConfirmation = 'awaiting_confirmation'; // paid, waiting for staff to confirm (manual mode)
    case Confirmed = 'confirmed';
    case Cancelled = 'cancelled';
    case Expired = 'expired';

    /** Statuses that occupy a unit and block availability. */
    public static function holding(): array
    {
        return [self::PendingPayment->value, self::UnderReview->value, self::AwaitingConfirmation->value, self::Confirmed->value];
    }

    /** Not confirmed yet, but still holding its units: staff may confirm these. */
    public function canConfirm(): bool
    {
        return in_array($this, [self::PendingPayment, self::UnderReview, self::AwaitingConfirmation], true);
    }

    public function label(): string
    {
        return match ($this) {
            self::PendingPayment => 'بانتظار الدفع',
            self::UnderReview => 'بانتظار مراجعة الدفع',
            self::AwaitingConfirmation => 'بانتظار التأكيد',
            self::Confirmed => 'مؤكد',
            self::Cancelled => 'ملغي',
            self::Expired => 'انتهت المهلة',
        };
    }
}
