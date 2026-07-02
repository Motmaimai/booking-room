<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Wallet;
use App\Models\Transaction;
use Illuminate\Support\Facades\DB;

class BookingPaymentService
{
    public function __construct(
        protected TransactionService $transactionService,
        protected WalletService $walletService
    ) {}

    public function lockEscrow(
        Booking $booking,
        float $subtotal,
        float $taxAmount,
        float $platformFee
    ): void
    {
        DB::transaction(function () use (
            $booking,
            $subtotal,
            $taxAmount,
            $platformFee
        ) {

            $customerWallet = Wallet::firstOrCreate(
                [
                    'user_id' => $booking->user_id
                ],
                [
                    'balance' => 0,
                    'frozen_balance' => 0,
                    'type' => Wallet::TYPE_CUSTOMER
                ]
            );

            $total = $subtotal + $taxAmount + $platformFee;

            $this->transactionService->create(
                $customerWallet,
                [
                    'booking_id'   => $booking->id,
                    'type'         => Transaction::TYPE_DEPOSIT,
                    'direction'    => 'in',
                    'gross_amount' => $total,
                    'net_amount'   => $total,
                    'fee_amount'   => $platformFee,
                    'status'       => Transaction::STATUS_SUCCESS,
                ]
            );

            $this->transactionService->create(
                $customerWallet,
                [
                    'booking_id'   => $booking->id,
                    'type'         => Transaction::TYPE_DEBIT_FROZEN,
                    'direction'    => 'out',
                    'gross_amount' => $total,
                    'net_amount'   => $total,
                    'fee_amount'   => $platformFee,
                    'status'       => Transaction::STATUS_PENDING,
                ]
            );

            $this->walletService->freeze(
                $customerWallet,
                $total
            );
        });
    }

    public function releaseEscrow(Booking $booking): void
    {
        DB::transaction(function () use ($booking) {

            $hotelWallet = Wallet::firstOrCreate(
                [
                    'user_id' => $booking->hotel->owner_id,
                ],
                [
                    'balance' => 0,
                    'frozen_balance' => 0,
                    'type' => Wallet::TYPE_HOTEL,
                ]
            );

            $adminWallet = Wallet::where(
                'type',
                Wallet::TYPE_ADMIN
            )->firstOrFail();

            $hotelAmount = $booking->hotel_amount;
            $commission = $booking->platform_fee;

            // Tiền khách sạn nhận được
            $hotelWallet->increment(
                'balance',
                $hotelAmount
            );

            // Doanh thu nền tảng
            $adminWallet->increment(
                'balance',
                $commission
            );

            // Giao dịch payout
            $this->transactionService->create(
                $hotelWallet,
                [
                    'booking_id' => $booking->id,
                    'type' => Transaction::TYPE_PAYOUT,
                    'direction' => 'in',
                    'gross_amount' => $hotelAmount,
                    'net_amount' => $hotelAmount,
                    'status' => Transaction::STATUS_SUCCESS,
                ]
            );

            // Giao dịch commission
            $this->transactionService->create(
                $adminWallet,
                [
                    'booking_id' => $booking->id,
                    'type' => Transaction::TYPE_PLATFORM_FEE,
                    'direction' => 'in',
                    'gross_amount' => $commission,
                    'net_amount' => $commission,
                    'status' => Transaction::STATUS_SUCCESS,
                ]
            );
        });
    }
}
