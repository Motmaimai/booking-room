<?php

namespace App\Services\Map;

use App\Models\Place;
use App\Services\Media\ImageUploadService;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

/**
 * Marker địa điểm theo khung nhìn bản đồ (GeoJSON FeatureCollection, tọa độ [lng, lat]).
 *
 * - Chỉ địa điểm đã công khai và có tọa độ hợp lệ trong vùng phục vụ.
 * - Chỉ chọn các cột cần cho marker; ảnh đại diện lấy bằng subquery (không N+1).
 * - Giới hạn số marker; ưu tiên địa điểm nhiều lượt xem khi bị cắt bớt.
 * - Zoom thấp + nhiều địa điểm: gom cụm phía server theo lưới (payload nhỏ, không gửi hàng nghìn điểm).
 * - Cache theo bbox đã làm tròn ra ngoài + bộ lọc; xoá cache khi địa điểm thay đổi (MapCache::bump()).
 */
class MapPlaceQuery
{
    public function __construct(
        private readonly CoordinateValidator $coordinates,
        private readonly Cache $cache,
    ) {}

    /**
     * @param  array{0: float, 1: float, 2: float, 3: float}  $bbox  [west, south, east, north]
     * @param  array{province_id?: ?string, category_id?: ?string, q?: ?string}  $filters
     * @param  float|null  $zoom  Mức zoom hiện tại — ở zoom thấp với nhiều địa điểm, trả về ô lưới đã gom thay vì từng điểm
     * @return array{type: string, features: array<int, array<string, mixed>>, meta: array<string, mixed>}
     */
    public function features(array $bbox, array $filters = [], ?float $zoom = null): array
    {
        // Không có địa điểm nào ngoài vùng phục vụ → cắt bbox về vùng đó (cache hiệu quả hơn, truy vấn hẹp hơn)
        $region = config('maps.service_region');
        $bbox = $this->roundOutward([
            max($bbox[0], $region['west']), max($bbox[1], $region['south']),
            min($bbox[2], $region['east']), min($bbox[3], $region['north']),
        ]);

        if ($bbox[0] >= $bbox[2] || $bbox[1] >= $bbox[3]) {
            return ['type' => 'FeatureCollection', 'features' => [], 'meta' => ['count' => 0, 'total' => 0, 'truncated' => false, 'grid' => false, 'bbox' => $bbox]];
        }
        $filters = array_filter([
            'province_id' => $filters['province_id'] ?? null,
            'category_id' => $filters['category_id'] ?? null,
            'q' => isset($filters['q']) ? mb_strtolower(trim($filters['q'])) : null,
        ], fn ($value) => filled($value));
        $gridZoom = $zoom !== null && $zoom < config('maps.api.grid_below_zoom', 9) ? (int) floor($zoom) : null;

        $key = 'maps:places:v'.MapCache::version().':'.md5(json_encode([$bbox, $filters, $gridZoom]));

        return $this->cache->remember($key, config('maps.api.cache_seconds', 120), function () use ($bbox, $filters, $gridZoom) {
            $base = $this->baseQuery($bbox, $filters);

            if ($gridZoom !== null && (clone $base)->count() > config('maps.api.grid_threshold', 500)) {
                return $this->grid($base, $gridZoom, $bbox);
            }

            return $this->points($base, $bbox);
        });
    }

    /**
     * Địa điểm công khai, tọa độ hợp lệ, trong bbox và khớp bộ lọc.
     */
    private function baseQuery(array $bbox, array $filters): QueryBuilder
    {
        [$west, $south, $east, $north] = $bbox;

        $query = Place::query()->toBase()
            ->where('places.is_published', true)
            ->whereBetween('places.lat', [$south, $north])
            ->whereBetween('places.lng', [$west, $east])
            ->when($filters['province_id'] ?? null, fn ($q, $id) => $q->where('places.province_id', $id))
            ->when($filters['category_id'] ?? null, fn ($q, $id) => $q->where('places.category_id', $id))
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->where('places.title', 'like', '%'.$term.'%'));

        $this->coordinates->scopeMappable($query);

        return $query;
    }

    private function points(QueryBuilder $query, array $bbox): array
    {
        $limit = (int) config('maps.api.max_features', 2000);

        $rows = $query
            ->select(['places.id', 'places.slug', 'places.title', 'places.lat', 'places.lng', 'places.category_id'])
            ->selectSub(
                DB::table('place_images')->select('image')->whereColumn('place_images.place_id', 'places.id')
                    ->orderByDesc('is_primary')->orderBy('created_at')->limit(1),
                'thumb'
            )
            ->orderByDesc('places.views')
            ->limit($limit + 1)
            ->get();

        $features = $rows->take($limit)->map(fn ($row) => [
            'type' => 'Feature',
            // GeoJSON: [kinh độ, vĩ độ] — 5 chữ số thập phân ≈ 1 m
            'geometry' => ['type' => 'Point', 'coordinates' => [round((float) $row->lng, 5), round((float) $row->lat, 5)]],
            'properties' => [
                'id' => $row->id,
                'slug' => $row->slug,
                'title' => $row->title,
                'category_id' => $row->category_id,
                'thumb' => $row->thumb ? ImageUploadService::publicUrl(ImageUploadService::variantPath($row->thumb, 320)) : null,
            ],
        ])->values()->all();

        return [
            'type' => 'FeatureCollection',
            'features' => $features,
            'meta' => ['count' => count($features), 'total' => count($features), 'truncated' => $rows->count() > $limit, 'grid' => false, 'bbox' => $bbox],
        ];
    }

    /**
     * Gom địa điểm thành ô lưới (≈ 32 px ở mức zoom hiện tại), mỗi ô một điểm tại tọa độ trung bình.
     */
    private function grid(QueryBuilder $query, int $zoom, array $bbox): array
    {
        $size = 360 / (2 ** $zoom) / 8;

        $cells = $query
            ->selectRaw('ROUND(places.lat / ?) as gy, ROUND(places.lng / ?) as gx, COUNT(*) as total, AVG(places.lat) as lat, AVG(places.lng) as lng', [$size, $size])
            ->groupBy('gy', 'gx')
            ->get();

        $features = $cells->map(fn ($cell) => [
            'type' => 'Feature',
            'geometry' => ['type' => 'Point', 'coordinates' => [round((float) $cell->lng, 5), round((float) $cell->lat, 5)]],
            'properties' => ['cell' => true, 'count' => (int) $cell->total],
        ])->values()->all();

        return [
            'type' => 'FeatureCollection',
            'features' => $features,
            'meta' => ['count' => count($features), 'total' => (int) $cells->sum('total'), 'truncated' => false, 'grid' => true, 'bbox' => $bbox],
        ];
    }

    /**
     * Làm tròn bbox ra phía ngoài để các khung nhìn gần nhau dùng chung cache (kết quả luôn là tập bao).
     *
     * @param  array{0: float, 1: float, 2: float, 3: float}  $bbox
     * @return array{0: float, 1: float, 2: float, 3: float}
     */
    private function roundOutward(array $bbox): array
    {
        $factor = 10 ** (int) config('maps.api.bbox_precision', 2);

        return [
            floor($bbox[0] * $factor) / $factor,
            floor($bbox[1] * $factor) / $factor,
            ceil($bbox[2] * $factor) / $factor,
            ceil($bbox[3] * $factor) / $factor,
        ];
    }
}
