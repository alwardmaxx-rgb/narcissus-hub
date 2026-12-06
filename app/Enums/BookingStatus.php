<?php

namespace App\Enums;

enum BookingStatus: string
{
    case PendingPayment = 'pending_payment';
    case UnderReview = 'under_review';
    case Confirmed = 'confirmed';
    case Cancelled = 'cancelled';
    case Expired = 'expired';

    /** Statuses that occupy a unit and block availability. */
    public static function holding(): array
    {
        return [self::PendingPayment->value, self::UnderReview->value, self::Confirmed->value];
    }

    public function label(): string
    {
        return match ($this) {
            self::PendingPayment => 'بانتظار الدفع',
            self::UnderReview => 'بانتظار مراجعة الدفع',
            self::Confirmed => 'مؤكد',
            self::Cancelled => 'ملغي',
            self::Expired => 'انتهت المهلة',
        };
    }
}
