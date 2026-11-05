<?php

namespace App\Services\Booking;

use App\Mail\CustomerBookingConfirmedMail;
use App\Mail\HotelNewBookingMail;
use App\Models\Booking;
use App\Services\Telegram\Messages\SystemMessages;
use App\Services\Telegram\TelegramNotificationService;
use Illuminate\Contracts\Mail\Mailer;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Email xác nhận đơn cho khách và thông báo đơn mới cho khách sạn.
 * Lỗi gửi mail được ghi log, báo về Telegram (nhóm system) và không làm hỏng luồng đặt phòng (đơn đã được lưu).
 */
class BookingNotifier
{
    public function __construct(
        private readonly Mailer $mailer,
        private readonly TelegramNotificationService $telegram,
        private readonly SystemMessages $systemMessages,
    ) {}

    public function sendConfirmation(Booking $booking): void
    {
        try {
            $this->mailer->to($booking->customer_email)->send(new CustomerBookingConfirmedMail($booking));

            if ($booking->hotel?->email) {
                $this->mailer->to($booking->hotel->email)->send(new HotelNewBookingMail($booking));
            }
        } catch (Throwable $e) {
            // Ghi log trực tiếp (không qua report()) để không phát thêm cảnh báo "lỗi hệ thống" trùng với cảnh báo dưới
            Log::error('Gửi email xác nhận booking thất bại', ['booking' => $booking->booking_code, 'exception' => $e]);
            $this->telegram->send($this->systemMessages->bookingMailFailed($booking, $e));
        }
    }
}
