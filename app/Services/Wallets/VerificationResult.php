<?php

namespace App\Services\Wallets;

final class VerificationResult
{
    private function __construct(
        public readonly string $outcome, // verified | rejected | review
        public readonly ?int $amount = null,
        public readonly ?string $reason = null,
        public readonly array $raw = [],
    ) {}

    public static function verified(int $amount, array $raw = []): self
    {
        return new self('verified', $amount, null, $raw);
    }

    public static function rejected(string $reason, array $raw = []): self
    {
        return new self('rejected', null, $reason, $raw);
    }

    public static function needsReview(): self
    {
        return new self('review');
    }
}
