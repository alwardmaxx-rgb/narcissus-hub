<?php

namespace App\Services\Wallets;

use App\Models\Payment;

/** No API yet: the accountant matches the transaction against the wallet statement. */
class ManualAdapter implements WalletAdapter
{
    public function checkTransaction(Payment $payment): VerificationResult
    {
        return VerificationResult::needsReview();
    }
}
