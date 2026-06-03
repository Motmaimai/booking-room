<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail as BaseVerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\URL;
use Carbon\Carbon;

class VerifyEmail extends BaseVerifyEmail
{
    /**
     * Build the mail representation of the notification.
     */
    public function toMail($notifiable): MailMessage
    {
        // Sinh ra URL xác thực bảo mật và có thời hạn của Laravel
        $verificationUrl = $this->verificationUrl($notifiable);

        // Trả về một Blade View tùy biến hoàn toàn do anh tự thiết kế
        return (new MailMessage)
            ->subject('[' . config('app.name') . '] Xác thực tài khoản của bạn')
            ->view('emails.verify-email', [
                'user' => $notifiable,
                'url'  => $verificationUrl
            ]);
    }

    /**
     * Sinh URL xác thực (Giữ nguyên logic bảo mật của Laravel)
     */
    protected function verificationUrl($notifiable)
    {
        return URL::temporarySignedRoute(
            'verification.verify',
            Carbon::now()->addMinutes(config('auth.notifications.verification.expire', 60)),
            [
                'id' => $notifiable->getKey(),
                'hash' => sha1($notifiable->getEmailForVerification()),
            ]
        );
    }
}
