<?php

namespace App\Services\Wallets;

use App\Models\Payment;

/**
 * One adapter per Yemeni wallet (Jaib, Floosak, Kuraimi, Jawali, OneCash ...).
 * Each wallet gives its merchant API documentation only after the merchant agreement,
 * so every wallet starts on ManualAdapter and gets its own adapter class later.
 */
interface WalletAdapter
{
    /**
     * Look up a transfer the guest says they made.
     * Return VerificationResult::needsReview() when the wallet has no lookup API.
     */
    public function checkTransaction(Payment $payment): VerificationResult;
}
