<?php

namespace App\Services\Map;

/**
 * Phân loại tọa độ của một địa điểm để quyết định có hiển thị trên bản đồ hay không.
 *
 * Chỉ tọa độ "valid" mới được vẽ marker. Không sửa / đảo tọa độ tự động: trường hợp nghi bị đảo
 * được đánh dấu để quản trị viên xử lý.
 */
class CoordinateValidator
{
    public const VALID = 'valid';

    public const MISSING = 'missing';

    public const ZERO = 'zero';                 // 0,0 — giá trị mặc định / lỗi nhập liệu

    public const OUT_OF_RANGE = 'out_of_range'; // lat ∉ [-90, 90] hoặc lng ∉ [-180, 180]

    public const SWAPPED = 'swapped';           // nằm ngoài vùng phục vụ nhưng đảo lại thì nằm trong

    public const OUTSIDE_REGION = 'outside_region'; // hợp lệ về mặt số nhưng ngoài Việt Nam (kể cả hai quần đảo)

    public const LABELS = [
        self::VALID => 'Hợp lệ',
        self::MISSING => 'Thiếu tọa độ',
        self::ZERO => 'Tọa độ 0,0',
        self::OUT_OF_RANGE => 'Ngoài phạm vi hợp lệ',
        self::SWAPPED => 'Nghi bị đảo lat/lng',
        self::OUTSIDE_REGION => 'Ngoài vùng phục vụ',
    ];

    public function classify(mixed $lat, mixed $lng): string
    {
        if (! is_numeric($lat) || ! is_numeric($lng)) {
            return self::MISSING;
        }

        $lat = (float) $lat;
        $lng = (float) $lng;

        if ($lat == 0.0 && $lng == 0.0) {
            return self::ZERO;
        }

        if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
            return $this->inRegion($lng, $lat) ? self::SWAPPED : self::OUT_OF_RANGE;
        }

        if ($this->inRegion($lat, $lng)) {
            return self::VALID;
        }

        return $this->inRegion($lng, $lat) ? self::SWAPPED : self::OUTSIDE_REGION;
    }

    public function isValid(mixed $lat, mixed $lng): bool
    {
        return $this->classify($lat, $lng) === self::VALID;
    }

    public function inRegion(float $lat, float $lng): bool
    {
        $region = config('maps.service_region');

        return $lat >= $region['south'] && $lat <= $region['north']
            && $lng >= $region['west'] && $lng <= $region['east'];
    }

    /**
     * Ràng buộc SQL tương ứng với "valid" để lọc ngay trong truy vấn (dùng index lat/lng).
     *
     * @param  \Illuminate\Database\Eloquent\Builder|\Illuminate\Database\Query\Builder  $query
     */
    public function scopeValid($query, string $table = 'places'): void
    {
        $region = config('maps.service_region');

        $query->whereNotNull("{$table}.lat")
            ->whereNotNull("{$table}.lng")
            ->whereBetween("{$table}.lat", [$region['south'], $region['north']])
            ->whereBetween("{$table}.lng", [$region['west'], $region['east']]);
    }

    /**
     * Tọa độ được phép hiển thị trên bản đồ công khai: hợp lệ và không bị đánh dấu chờ xác minh / thất bại
     * (vd. tọa độ giữ chỗ trùng nhau sẽ không bị vẽ chồng lên một điểm sai).
     *
     * @param  \Illuminate\Database\Eloquent\Builder|\Illuminate\Database\Query\Builder  $query
     */
    public function scopeMappable($query, string $table = 'places'): void
    {
        $this->scopeValid($query, $table);

        $query->where(fn ($q) => $q->whereNull("{$table}.location_status")
            ->orWhereIn("{$table}.location_status", [\App\Models\Place::LOCATION_VERIFIED, \App\Models\Place::LOCATION_AUTO]));
    }
}
