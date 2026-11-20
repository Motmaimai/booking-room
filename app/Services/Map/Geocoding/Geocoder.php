<?php

namespace App\Services\Map\Geocoding;

/**
 * Hợp đồng chung cho nhà cung cấp geocoding (đổi provider bằng config maps.geocoding.driver).
 */
interface Geocoder
{
    /**
     * Tìm tọa độ cho một chuỗi địa chỉ, giới hạn trong vùng phục vụ (Việt Nam + hai quần đảo).
     *
     * @return array<int, GeocodeCandidate> Sắp theo mức liên quan giảm dần
     *
     * @throws GeocodingException
     */
    public function search(string $query, int $limit = 5): array;

    public function name(): string;
}
