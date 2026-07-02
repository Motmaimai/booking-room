<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\Wallet;

class TransactionService
{
    public function create(
        Wallet $wallet,
        array $data
    ): Transaction {
        return Transaction::create([
            'booking_id'             => $data['booking_id'] ?? null,
            'wallet_id'              => $wallet->id,

            'type'                   => $data['type'],
            'direction'              => $data['direction'] ?? null,
            'status'                 => $data['status'] ?? Transaction::STATUS_PENDING,

            'gross_amount'           => $data['gross_amount'] ?? 0,
            'fee_amount'             => $data['fee_amount'] ?? 0,
            'tax_amount'             => $data['tax_amount'] ?? 0,
            'net_amount'             => $data['net_amount'] ?? 0,

            'commission_rate'        => $data['commission_rate'] ?? 0,
            'commission_amount'      => $data['commission_amount'] ?? 0,

            'payment_method'         => $data['payment_method'] ?? null,
            'external_transaction_id'=> $data['external_transaction_id'] ?? null,

            'reference_code'         => $data['reference_code'] ?? null,
            'metadata'               => $data['metadata'] ?? null,
        ]);
    }
}
