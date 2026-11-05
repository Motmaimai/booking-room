<?php

namespace App\Services\Telegram\Messages;

use App\Models\Booking;
use App\Services\Telegram\TelegramChannel;
use App\Services\Telegram\TelegramFormat as F;
use App\Services\Telegram\TelegramMessage;
use Throwable;

/**
 * Cảnh báo kỹ thuật. Mỗi loại lỗi chỉ báo một lần trong khoảng `telegram.system_alert_throttle`.
 * Không đưa stack trace, SQL hay dữ liệu người dùng vào tin nhắn.
 */
class SystemMessages
{
    public function exception(Throwable $e, ?string $url = null): TelegramMessage
    {
        $location = str_replace(base_path().'/', '', $e->getFile()).':'.$e->getLine();

        $html = F::lines([
            F::title('🔥', 'Lỗi hệ thống'),
            '',
            ['⚙️ Loại lỗi:', $e::class],
            ['📄 Vị trí:', $location],
            ['🌐 Đường dẫn:', $url],
            ['🖥️ Môi trường:', app()->environment()],
            ['🕒 Thời gian:', F::now()],
            '',
            '<i>Chi tiết xem trong storage/logs. Lỗi giống hệt sẽ không được báo lại trong '.$this->throttleMinutes().' phút.</i>',
        ]);

        return $this->throttled('system.exception', $html, $e::class.$location);
    }

    public function queueJobFailed(string $job, string $queue, Throwable $e): TelegramMessage
    {
        $html = F::lines([
            F::title('🧯', 'Queue job thất bại'),
            '',
            ['🧩 Job:', $job],
            ['📥 Hàng đợi:', $queue],
            ['⚙️ Lỗi:', $e::class],
            ['🕒 Thời gian:', F::now()],
            '',
            '<i>Kiểm tra bằng: php artisan queue:failed</i>',
        ]);

        return $this->throttled('system.queue_failed', $html, $job.$e::class);
    }

    public function bookingMailFailed(Booking $booking, Throwable $e): TelegramMessage
    {
        $html = F::lines([
            F::title('📧', 'Lỗi gửi email xác nhận booking'),
            '',
            ['🆔 Mã đơn:', $booking->booking_code],
            ['⚙️ Lỗi:', $e::class],
            ['🕒 Thời gian:', F::now()],
            '',
            '<i>Khách và khách sạn có thể chưa nhận được email xác nhận.</i>',
        ]);

        return new TelegramMessage(TelegramChannel::SYSTEM, 'system.booking_mail_failed', $html, [], "system.booking_mail_failed:{$booking->id}");
    }

    private function throttled(string $event, string $html, string $fingerprint): TelegramMessage
    {
        return new TelegramMessage(TelegramChannel::SYSTEM, $event, $html, [], $event.':'.md5($fingerprint), config('telegram.system_alert_throttle', 900));
    }

    private function throttleMinutes(): int
    {
        return (int) ceil(config('telegram.system_alert_throttle', 900) / 60);
    }
}
