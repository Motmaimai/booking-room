<?php

namespace App\View\Components\Discovery;

use App\Models\Category;
use App\Models\Place;
use App\Models\Province;
use App\Services\Map\CoordinateValidator;
use App\Services\Map\MapCache;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * Bản đồ khám phá địa điểm check-in trên trang chủ. Component chỉ chuẩn bị cấu hình ban đầu;
 * marker được tải theo khung nhìn qua API /api/discovery/map/places.
 */
class Map extends Component
{
    public function __construct(
        private readonly CoordinateValidator $coordinates,
        public readonly bool $explorer = false,
    ) {}

    public function render(): View
    {
        $provinces = Province::with('translations')->get()
            ->map(fn (Province $p) => ['id' => $p->id, 'slug' => $p->slug, 'name' => $p->name])
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)->values();

        $categories = Category::with('translations')->get()
            ->map(fn (Category $c) => ['id' => $c->id, 'name' => $c->name, 'icon' => $c->icon])
            ->values();

        // Tỉnh đang chọn trong ngữ cảnh vị trí hiện có (session user_province = slug)
        $initialProvince = $provinces->firstWhere('slug', session('user_province'));

        return view('components.discovery.map', [
            'config' => [
                'styleUrl' => config('maps.style_url'),
                'attribution' => config('maps.attribution'),
                'defaultBounds' => config('maps.default_bounds'),
                'islandsUrl' => asset(config('maps.island_labels_url')),
                'archipelagoZones' => array_values(config('maps.archipelago_label_zones')),
                'placesUrl' => route('api.discovery.map.places'),
                'placeUrl' => route('api.discovery.map.places.show', ['place' => '__ID__']),
                'boundsUrl' => route('api.discovery.map.provinces.bounds', ['province' => '__ID__']),
                'provinces' => $provinces,
                'categories' => $categories,
                'initialProvinceId' => $initialProvince['id'] ?? null,
                'explorer' => $this->explorer,
            ],
            'counts' => $this->counts(),
        ]);
    }

    /**
     * @return array{published: int, mappable: int, missing: int}
     */
    private function counts(): array
    {
        return Cache::remember('maps:home-counts:v'.MapCache::version(), 600, function () {
            $published = Place::where('is_published', true)->count();
            $mappable = Place::where('is_published', true)->toBase();
            $this->coordinates->scopeMappable($mappable);
            $mappable = $mappable->count();

            return ['published' => $published, 'mappable' => $mappable, 'missing' => $published - $mappable];
        });
    }
}
