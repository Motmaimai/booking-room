<?php

namespace App\Console\Commands\Telegram;

use App\Models\Booking;
use App\Services\Telegram\Messages\BookingMessages;
use App\Services\Telegram\TelegramNotificationService;
use Illuminate\Console\Command;

class TelegramPendingBookingsCommand extends Command
{
    protected $signature = 'telegram:pending-bookings';

    protected $description = 'Nhắc các booking chờ xác nhận quá thời gian quy định (TELEGRAM_PENDING_BOOKING_HOURS)';

    public function handle(TelegramNotificationService $telegram, BookingMessages $messages): int
    {
        $hours = (int) config('telegram.pending_booking_hours', 12);

        $bookings = Booking::with('hotel')
            ->where('status', Booking::STATUS_PENDING)
            ->where('created_at', '<=', now()->subHours($hours))
            ->orderBy('created_at')
            ->get();

        if ($bookings->isEmpty()) {
            $this->info('Không có booking chờ quá hạn.');

            return self::SUCCESS;
        }

        // Cùng danh sách đơn chỉ nhắc một lần / ngày (dedupe theo tập mã đơn)
        $telegram->send($messages->pendingOverdue($bookings, $hours));
        $this->info("{$bookings->count()} booking chờ xác nhận quá {$hours} giờ.");

        return self::SUCCESS;
    }
}
