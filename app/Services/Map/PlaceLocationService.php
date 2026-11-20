<?php

namespace App\Services\Map;

use App\Exceptions\BusinessException;
use App\Models\Place;

/**
 * Quản trị viên đặt / xác minh vị trí địa điểm.
 */
class PlaceLocationService
{
    public function __construct(private readonly CoordinateValidator $coordinates) {}

    /**
     * @throws BusinessException khi tọa độ không hợp lệ hoặc nằm ngoài vùng phục vụ
     */
    public function setByAdmin(Place $place, float $lat, float $lng, bool $verified): Place
    {
        $result = $this->coordinates->classify($lat, $lng);

        if ($result !== CoordinateValidator::VALID) {
            throw new BusinessException('Tọa độ không hợp lệ: '.CoordinateValidator::LABELS[$result].'.');
        }

        $place->forceFill([
            'lat' => round($lat, 8),
            'lng' => round($lng, 8),
            'location_source' => Place::LOCATION_SOURCE_ADMIN,
            'location_status' => $verified ? Place::LOCATION_VERIFIED : Place::LOCATION_NEEDS_REVIEW,
            'location_checked_at' => now(),
        ])->save();

        return $place;
    }

    /**
     * Xác nhận tọa độ hiện tại (vd. tọa độ geocoding tự lưu) là chính xác.
     */
    public function verifyCurrent(Place $place): Place
    {
        if (! $this->coordinates->isValid($place->lat, $place->lng)) {
            throw new BusinessException('Địa điểm chưa có tọa độ hợp lệ để xác minh.');
        }

        $place->forceFill(['location_status' => Place::LOCATION_VERIFIED, 'location_checked_at' => now()])->save();

        return $place;
    }

    /**
     * Chấp nhận một ứng viên geocoding đang chờ duyệt.
     */
    public function acceptCandidate(Place $place, int $index = 0): Place
    {
        $candidate = $place->geocode_candidate['candidates'][$index] ?? null;

        if (! $candidate) {
            throw new BusinessException('Không có gợi ý tọa độ để chấp nhận.');
        }

        $this->setByAdmin($place, (float) $candidate['lat'], (float) $candidate['lng'], verified: true);
        $place->forceFill(['location_source' => Place::LOCATION_SOURCE_GEOCODED])->save();

        return $place;
    }

    /**
     * Cho phép geocode lại (xoá trạng thái thất bại / số lần thử). Không áp dụng cho vị trí đã xác minh.
     */
    public function resetGeocoding(Place $place): void
    {
        if ($place->location_status === Place::LOCATION_VERIFIED) {
            return;
        }

        $place->forceFill(['geocode_attempts' => 0, 'location_status' => null, 'geocode_candidate' => null, 'location_checked_at' => null])->save();
    }
}
