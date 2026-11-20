<?php

namespace App\Services\Map\Geocoding;

use RuntimeException;

/**
 * Lỗi khi gọi nhà cung cấp geocoding.
 * temporary: thử lại sau được (timeout, 5xx, vượt hạn mức). retryAfter: số giây nên chờ.
 */
class GeocodingException extends RuntimeException
{
    public function __construct(string $message, public readonly bool $temporary = true, public readonly ?int $retryAfter = null)
    {
        parent::__construct($message);
    }

    public static function rateLimited(int $retryAfter = 1): self
    {
        return new self('Đã đạt giới hạn tần suất geocoding.', true, $retryAfter);
    }
}
