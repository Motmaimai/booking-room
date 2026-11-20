<?php

namespace App\Services\Map;

use Illuminate\Support\Facades\Cache;

/**
 * Phiên bản cache dữ liệu bản đồ: tăng khi địa điểm thay đổi để mọi khoá cache cũ hết hiệu lực.
 */
final class MapCache
{
    private const KEY = 'maps:places:version';

    public static function version(): int
    {
        return (int) Cache::get(self::KEY, 1);
    }

    public static function bump(): void
    {
        Cache::forever(self::KEY, self::version() + 1);
    }
}
