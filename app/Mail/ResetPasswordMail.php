<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ResetPasswordMail extends Mailable
{
    use Queueable, SerializesModels;

    public $url;

    /**
     * Khởi tạo mailable và tự động xây dựng đường dẫn Reset mật khẩu chuẩn Laravel
     */
    public function __construct($token, $email)
    {
        // Tạo URL khớp chính xác với Route mặc định của Laravel Breeze
        $this->url = url(route('password.reset', [
            'token' => $token,
            'email' => $email,
        ], false));
    }

    /**
     * Thiết lập tiêu đề Email gửi đi
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: '🔒 Khôi Phục Mật Mã Hành Trình - ' . config('app.name'),
        );
    }

    /**
     * Chỉ định file giao diện Blade xử lý HTML mail
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.reset-password',
        );
    }

    /**
     * Cấu hình đính kèm (nếu có)
     */
    public function attachments(): array
    {
        return [];
    }
}
