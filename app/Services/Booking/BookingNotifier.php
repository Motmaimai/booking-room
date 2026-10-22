<?php

namespace App\Services\Booking;

use App\Mail\CustomerBookingConfirmedMail;
use App\Mail\HotelNewBookingMail;
use App\Models\Booking;
use Illuminate\Contracts\Mail\Mailer;
use Throwable;

/**
 * Email xác nhận đơn cho khách và thông báo đơn mới cho khách sạn.
 * Lỗi gửi mail được ghi log và không làm hỏng luồng đặt phòng (đơn đã được lưu).
 */
class BookingNotifier
{
    public function __construct(private readonly Mailer $mailer)
    {
    }

    public function sendConfirmation(Booking $booking): void
    {
        try {
            $this->mailer->to($booking->customer_email)->send(new CustomerBookingConfirmedMail($booking));

            if ($booking->hotel?->email) {
                $this->mailer->to($booking->hotel->email)->send(new HotelNewBookingMail($booking));
            }
        } catch (Throwable $e) {
            report($e);
        }
    }
}
