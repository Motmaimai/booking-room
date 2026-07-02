<?php

namespace App\Services;

use App\Models\Wallet;

class WalletService
{
    public function freeze(
        Wallet $wallet,
        float $amount
    ): void {

        $wallet->increment(
            'frozen_balance',
            $amount
        );
    }

    public function unfreeze(
        Wallet $wallet,
        float $amount
    ): void {

        $wallet->decrement(
            'frozen_balance',
            $amount
        );
    }

    public function deposit(
        Wallet $wallet,
        float $amount
    ): void {

        $wallet->increment(
            'balance',
            $amount
        );
    }

    public function withdraw(
        Wallet $wallet,
        float $amount
    ): void {

        $wallet->decrement(
            'balance',
            $amount
        );
    }
}
