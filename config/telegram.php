<?php

/*
|--------------------------------------------------------------------------
| Telegram Notification Service
|--------------------------------------------------------------------------
| Thông báo giám sát hoạt động CheckinNao gửi về Telegram cho quản trị viên.
| Xem TELEGRAM_NOTIFICATION.md để biết cách tạo bot, lấy Chat ID và triển khai.
*/

$csv = fn (?string $value) => array_values(array_filter(array_map('trim', explode(',', (string) $value))));

return [

    // Công tắc tổng. Tắt thì không có tin nào được đưa vào hàng đợi.
    'enabled' => (bool) env('TELEGRAM_NOTIFICATION_ENABLED', false),

    'bot_token' => env('TELEGRAM_BOT_TOKEN'),

    'api_base' => env('TELEGRAM_API_BASE', 'https://api.telegram.org'),

    /*
     | Nơi nhận theo nhóm. Mỗi nhóm nhận được nhiều Chat ID (phân cách bằng dấu phẩy);
     | nhóm để trống sẽ gửi về TELEGRAM_CHAT_ID (nhóm "admin").
     */
    'chats' => [
        'admin' => $csv(env('TELEGRAM_CHAT_ID')),
        'booking' => $csv(env('TELEGRAM_CHAT_ID_BOOKING')),
        'social' => $csv(env('TELEGRAM_CHAT_ID_SOCIAL')),
        'hotel' => $csv(env('TELEGRAM_CHAT_ID_HOTEL')),
        'system' => $csv(env('TELEGRAM_CHAT_ID_SYSTEM')),
    ],

    // Bật / tắt từng nhóm thông báo.
    'channels' => [
        'admin' => (bool) env('TELEGRAM_NOTIFY_ADMIN', true),
        'booking' => (bool) env('TELEGRAM_NOTIFY_BOOKING', true),
        'social' => (bool) env('TELEGRAM_NOTIFY_SOCIAL', true),
        'hotel' => (bool) env('TELEGRAM_NOTIFY_HOTEL', true),
        'system' => (bool) env('TELEGRAM_NOTIFY_SYSTEM', true),
    ],

    // Hàng đợi riêng để tin Telegram không chen vào job khác (chạy: queue:work --queue=telegram,default).
    'queue' => env('TELEGRAM_QUEUE', 'telegram'),
    'queue_connection' => env('TELEGRAM_QUEUE_CONNECTION'),

    'http' => [
        'timeout' => (int) env('TELEGRAM_TIMEOUT', 10),
        'connect_timeout' => (int) env('TELEGRAM_CONNECT_TIMEOUT', 5),
    ],

    // Số lần thử và khoảng chờ (giây) giữa các lần thử khi Telegram lỗi tạm thời.
    'retry' => [
        'tries' => (int) env('TELEGRAM_RETRY_TIMES', 5),
        'backoff' => [10, 30, 60, 180],
    ],

    // Khoảng thời gian (giây) chống gửi trùng cùng một sự kiện.
    'dedupe_ttl' => (int) env('TELEGRAM_DEDUPE_TTL', 86400),

    // Gom cảnh báo hệ thống giống nhau: mỗi loại lỗi chỉ báo một lần trong khoảng này (giây).
    'system_alert_throttle' => (int) env('TELEGRAM_SYSTEM_ALERT_THROTTLE', 900),

    // Gửi cảnh báo khi có exception chưa được xử lý (lỗi hệ thống nghiêm trọng).
    'report_exceptions' => (bool) env('TELEGRAM_REPORT_EXCEPTIONS', true),

    // Đơn chờ xác nhận quá số giờ này sẽ bị nhắc (lệnh telegram:pending-bookings).
    'pending_booking_hours' => (int) env('TELEGRAM_PENDING_BOOKING_HOURS', 12),

    // Chỉ gắn nút (inline keyboard) khi URL công khai được (Telegram từ chối localhost / IP nội bộ).
    'public_urls_only' => (bool) env('TELEGRAM_PUBLIC_URLS_ONLY', true),

    // Số tin gần nhất lưu lại để xem trên trang quản trị.
    'history_size' => 50,
];
