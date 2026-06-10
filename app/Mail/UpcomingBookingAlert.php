<?php

namespace App\Mail;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class UpcomingBookingAlert extends Mailable
{
    use Queueable, SerializesModels;

    public $booking;
    public $recipientType; // 'customer' hoặc 'hotel'

    public function __construct(Booking $booking, string $recipientType)
    {
        $this->booking = $booking;
        $this->recipientType = $recipientType;
    }

    public function envelope(): Envelope
    {
        $subject = $this->recipientType === 'customer'
            ? "🔔 Nhắc nhở: Lịch đặt phòng sắp đến ngày nhận (#{$this->booking->booking_code})"
            : "🏨 Thông báo: Có khách sắp Check-in phòng (#{$this->booking->booking_code})";

        return new Envelope(
            subject: $subject,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.upcoming-booking',
        );
    }
}
