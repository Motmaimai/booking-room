<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Collection;

class UnreadNotificationsSummaryMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public Collection $notifications;

    /**
     * Tạo một instance mới của Mailable.
     */
    public function __construct(Collection $notifications)
    {
        $this->notifications = $notifications;
    }

    /**
     * Định nghĩa tiêu đề email (Envelope).
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Bạn có các thông báo chưa đọc mới trên hệ thống',
        );
    }

    /**
     * Định nghĩa view hiển thị nội dung email (Content).
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.unread_notifications', // Trỏ tới file Blade view đã thiết kế giao diện
            with: [
                'notifications' => $this->notifications,
            ],
        );
    }

    /**
     * Lấy các tệp đính kèm nếu có.
     */
    public function attachments(): array
    {
        return [];
    }
}
