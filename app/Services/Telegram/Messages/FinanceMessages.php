<?php

namespace App\Services\Telegram\Messages;

use App\Models\Booking;
use App\Models\Transaction;
use App\Services\Telegram\TelegramChannel;
use App\Services\Telegram\TelegramFormat as F;
use App\Services\Telegram\TelegramLinks;
use App\Services\Telegram\TelegramMessage;

/**
 * Dòng tiền nội bộ của nền tảng: giải ngân ký quỹ, hoa hồng, yêu cầu rút tiền, hoàn tiền.
 * CheckinNao chưa tích hợp cổng / webhook thanh toán nên không có sự kiện "thanh toán thành công" tự động.
 */
class FinanceMessages
{
    public function escrowReleased(Booking $booking): TelegramMessage
    {
        $booking->loadMissing(['hotel.owner']);

        $html = F::lines([
            F::title('💸', 'Giải ngân ký quỹ cho khách sạn'),
            '',
            ['🆔 Mã đơn:', $booking->booking_code],
            ['🏨 Khách sạn:', $booking->hotel?->name],
            ['👤 Chủ khách sạn:', $booking->hotel?->owner?->name],
            '',
            ['💵 Giá trị đơn:', F::money($booking->total_price)],
            ['🏨 Khách sạn thực nhận:', F::money($booking->hotel_amount)],
            ['🏦 Hoa hồng nền tảng:', F::money($booking->platform_fee)],
            ['🕒 Thời gian:', F::date($booking->escrow_released_at, 'H:i d/m/Y')],
        ]);

        return new TelegramMessage(TelegramChannel::BOOKING, 'payment.escrow_released', $html, F::buttons([
            F::button('🔍 Xem booking', TelegramLinks::admin('booking', $booking->id)),
            F::button('📒 Giao dịch', TelegramLinks::adminIndex('transaction')),
        ]), "payment.escrow_released:{$booking->id}");
    }

    public function withdrawalRequested(Transaction $transaction): TelegramMessage
    {
        return $this->transactionMessage($transaction, '🏧', 'Yêu cầu rút tiền của khách sạn', 'payout.requested');
    }

    public function payoutStatusChanged(Transaction $transaction): TelegramMessage
    {
        return $transaction->status === Transaction::STATUS_SUCCESS
            ? $this->transactionMessage($transaction, '✅', 'Chi trả cho khách sạn thành công', 'payout.succeeded')
            : $this->transactionMessage($transaction, '❌', 'Chi trả cho khách sạn thất bại', 'payout.failed');
    }

    public function refundRecorded(Transaction $transaction): TelegramMessage
    {
        return $this->transactionMessage($transaction, '↩️', 'Hoàn tiền cho khách hàng', 'payment.refund');
    }

    private function transactionMessage(Transaction $transaction, string $emoji, string $title, string $event): TelegramMessage
    {
        $transaction->loadMissing(['wallet.user', 'booking.hotel']);

        $html = F::lines([
            F::title($emoji, $title),
            '',
            ['🧾 Mã giao dịch:', $transaction->reference_code ?: $transaction->id],
            ['👤 Ví của:', $transaction->wallet?->user?->name],
            ['🆔 Mã đơn:', $transaction->booking?->booking_code],
            ['🏨 Khách sạn:', $transaction->booking?->hotel?->name],
            ['💵 Số tiền:', F::money($transaction->net_amount ?: $transaction->gross_amount)],
            ['📌 Trạng thái:', Transaction::getStatusLabel((string) $transaction->status)],
            ['🕒 Thời gian:', F::now()],
        ]);

        return new TelegramMessage(TelegramChannel::BOOKING, $event, $html, F::buttons([
            F::button('🔍 Xem giao dịch', TelegramLinks::admin('transaction', $transaction->id)),
        ]), "{$event}:{$transaction->id}");
    }
}
