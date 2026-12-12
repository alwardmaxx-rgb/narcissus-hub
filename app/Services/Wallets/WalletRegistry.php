<?php

namespace App\Services\Wallets;

use App\Models\Wallet;
use InvalidArgumentException;

class WalletRegistry
{
    /** adapter key => class. Add e.g. 'jaib' => JaibAdapter::class once its merchant API is available. */
    public const ADAPTERS = [
        'manual' => ManualAdapter::class,
    ];

    public function for(Wallet $wallet): WalletAdapter
    {
        $class = self::ADAPTERS[$wallet->adapter] ?? throw new InvalidArgumentException("Unknown wallet adapter {$wallet->adapter}");

        return app($class);
    }
}
