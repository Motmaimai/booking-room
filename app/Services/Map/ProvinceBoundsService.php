<?php

namespace App\Services\Map;

use App\Models\Place;
use App\Models\Province;
use App\Services\Map\Geocoding\Geocoder;
use Illuminate\Contracts\Cache\Repository as Cache;
use Throwable;

/**
 * Khung nhìn [west, south, east, north] của một tỉnh / thành để bản đồ di chuyển tới.
 *
 * 1. Ưu tiên khung bao các địa điểm công khai có tọa độ hợp lệ trong tỉnh (dữ liệu thật của CheckinNao).
 * 2. Nếu tỉnh chưa có địa điểm: tra khung hành chính qua geocoder một lần, cache 30 ngày.
 * Không tự đặt tọa độ tỉnh.
 */
class ProvinceBoundsService
{
    private const PADDING = 0.05; // độ — để marker sát mép không bị che

    public function __construct(
        private readonly CoordinateValidator $coordinates,
        private readonly Geocoder $geocoder,
        private readonly Cache $cache,
    ) {}

    /**
     * @return array{bounds: array{0: float, 1: float, 2: float, 3: float}, source: string}|null
     */
    public function for(Province $province): ?array
    {
        return $this->cache->remember('maps:province-bounds:v'.MapCache::version().':'.$province->id, 600, function () use ($province) {
            if ($bounds = $this->fromPlaces($province)) {
                return ['bounds' => $bounds, 'source' => 'places'];
            }

            $geocoded = $this->fromGeocoder($province);

            return $geocoded ? ['bounds' => $geocoded, 'source' => 'geocoder'] : null;
        });
    }

    private function fromPlaces(Province $province): ?array
    {
        $query = Place::query()->toBase()
            ->where('is_published', true)
            ->where('province_id', $province->id)
            ->selectRaw('MIN(lat) as south, MAX(lat) as north, MIN(lng) as west, MAX(lng) as east, COUNT(*) as total');

        $this->coordinates->scopeMappable($query);
        $row = $query->first();

        if (! $row || ! $row->total) {
            return null;
        }

        return [
            (float) $row->west - self::PADDING,
            (float) $row->south - self::PADDING,
            (float) $row->east + self::PADDING,
            (float) $row->north + self::PADDING,
        ];
    }

    private function fromGeocoder(Province $province): ?array
    {
        $key = 'maps:province-admin-bounds:'.$province->id;

        if ($this->cache->has($key)) {
            return $this->cache->get($key) ?: null;
        }

        try {
            $candidate = $this->geocoder->search($province->name.', Việt Nam', limit: 1)[0] ?? null;
        } catch (Throwable) {
            return null; // không cache lỗi tạm thời
        }

        $bounds = $candidate?->bounds;
        $this->cache->put($key, $bounds ?: false, now()->addDays(config('maps.geocoding.cache_days', 30)));

        return $bounds;
    }
}
