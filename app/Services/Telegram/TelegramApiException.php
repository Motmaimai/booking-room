<?php

namespace App\Services\Telegram;

use RuntimeException;

/**
 * Lỗi khi gọi Telegram Bot API. Thông điệp không bao giờ chứa bot token.
 */
class TelegramApiException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly ?int $status = null,
        public readonly ?int $retryAfter = null,
    ) {
        parent::__construct($message, $status ?? 0);
    }

    /**
     * Lỗi do dữ liệu / cấu hình (sai chat id, bot bị chặn, HTML sai…) — thử lại cũng vô ích.
     */
    public function isPermanent(): bool
    {
        return in_array($this->status, [400, 401, 403, 404], true);
    }
}
