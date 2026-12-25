<?php

namespace App\Services\Map;

/**
 * Khoảng cách trên mặt cầu. Tính bằng PHP để chạy giống nhau trên MySQL và SQLite.
 */
class GeoDistance
{
    private const EARTH_RADIUS_M = 6_371_000;

    public static function meters(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return 2 * self::EARTH_RADIUS_M * asin(min(1.0, sqrt($a)));
    }

    /**
     * Khung vuông bao quanh một điểm, dùng để lọc thô bằng index trước khi tính khoảng cách chính xác.
     *
     * @return array{south: float, north: float, west: float, east: float}
     */
    public static function boundingBox(float $lat, float $lng, float $radiusKm): array
    {
        $dLat = $radiusKm / 111;
        $dLng = $radiusKm / (111 * max(0.1, cos(deg2rad($lat))));

        return ['south' => $lat - $dLat, 'north' => $lat + $dLat, 'west' => $lng - $dLng, 'east' => $lng + $dLng];
    }
}
