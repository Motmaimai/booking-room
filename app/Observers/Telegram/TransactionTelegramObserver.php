<?php

namespace App\Observers\Telegram;

use App\Models\Transaction;
use App\Services\Telegram\ActorResolver;
use App\Services\Telegram\Messages\FinanceMessages;
use App\Services\Telegram\TelegramNotificationService;

/**
 * Chỉ báo các giao dịch cần người xử lý: yêu cầu rút tiền của khách sạn, kết quả chi trả, hoàn tiền.
 * Giao dịch ký quỹ / giải ngân gắn với booking đã được báo qua BookingTelegramObserver.
 */
class TransactionTelegramObserver extends TelegramObserver
{
    public function __construct(TelegramNotificationService $telegram, ActorResolver $actors, private readonly FinanceMessages $messages)
    {
        parent::__construct($telegram, $actors);
    }

    public function created(Transaction $transaction): void
    {
        if ($this->isWithdrawal($transaction)) {
            $this->afterCommit(fn () => $this->messages->withdrawalRequested($transaction));
        } elseif ($transaction->type === Transaction::TYPE_REFUND) {
            $this->afterCommit(fn () => $this->messages->refundRecorded($transaction));
        }
    }

    public function updated(Transaction $transaction): void
    {
        if ($this->isWithdrawal($transaction) && $transaction->wasChanged('status')
            && in_array($transaction->status, [Transaction::STATUS_SUCCESS, Transaction::STATUS_FAILED], true)) {
            $this->afterCommit(fn () => $this->messages->payoutStatusChanged($transaction));
        }
    }

    private function isWithdrawal(Transaction $transaction): bool
    {
        return $transaction->type === Transaction::TYPE_PAYOUT && $transaction->booking_id === null;
    }
}
