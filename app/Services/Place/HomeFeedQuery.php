<?php

namespace App\Services\Place;

use App\Models\Hotel;
use App\Models\Place;
use Illuminate\Support\Collection;

/**
 * Bảng tin trang chủ: địa điểm check-in mới, cứ 4 địa điểm chèn 1 khách sạn gợi ý.
 */
class HomeFeedQuery
{
    private const PLACES_PER_HOTEL = 4;

    /**
     * @param  int  $seed  Hạt giống ngẫu nhiên giữ thứ tự ổn định trong một phiên khi lọc theo tỉnh.
     * @return Collection<int, Place|Hotel>
     */
    public function items(?string $provinceId, int $limit, int $seed): Collection
    {
        $placesQuery = Place::with(['user', 'primaryImage', 'images', 'comments.user', 'province.translations'])
            ->where('is_published', true);

        $hotelsQuery = Hotel::with(['images', 'reviews'])->where('is_active', true);

        if ($provinceId) {
            $placesQuery->where('province_id', $provinceId)->inRandomOrder($seed);
            $hotelsQuery->where('province_id', $provinceId)->inRandomOrder($seed);
        }

        $places = $placesQuery->take($limit)->get();
        $hotels = $hotelsQuery->take((int) ceil($places->count() / self::PLACES_PER_HOTEL))->get();

        return $places->chunk(self::PLACES_PER_HOTEL)
            ->values()
            ->flatMap(fn (Collection $chunk, int $i) => $hotels->has($i) ? [...$chunk->values(), $hotels[$i]] : $chunk->values())
            ->values();
    }

    public function hasMore(?string $provinceId, int $limit): bool
    {
        return $limit < Place::query()
            ->where('is_published', true)
            ->when($provinceId, fn ($q) => $q->where('province_id', $provinceId))
            ->count();
    }
}
