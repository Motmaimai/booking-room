<?php

namespace App\Services\Telegram;

/**
 * Nhóm nhận thông báo. Mỗi nhóm có thể trỏ tới Chat ID riêng (config/telegram.php).
 */
final class TelegramChannel
{
    public const ADMIN = 'admin';

    public const BOOKING = 'booking';

    public const SOCIAL = 'social';

    public const HOTEL = 'hotel';

    public const SYSTEM = 'system';

    public const ALL = [self::ADMIN, self::BOOKING, self::SOCIAL, self::HOTEL, self::SYSTEM];

    public const LABELS = [
        self::ADMIN => 'Quản trị chung',
        self::BOOKING => 'Booking & thanh toán',
        self::SOCIAL => 'Cộng đồng check-in',
        self::HOTEL => 'Khách sạn & chủ khách sạn',
        self::SYSTEM => 'Cảnh báo hệ thống',
    ];
}
