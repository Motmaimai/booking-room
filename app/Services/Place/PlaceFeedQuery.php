<?php

namespace App\Services\Place;

use App\Models\Place;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Bảng tin địa điểm check-in công khai: tìm kiếm, lọc tỉnh / danh mục,
 * ưu tiên địa điểm thuộc tỉnh người dùng đang đứng.
 */
class PlaceFeedQuery
{
    /**
     * @param  array{search?: ?string, province_id?: mixed, category_id?: mixed, priority_province_slug?: ?string}  $filters
     */
    public function paginate(array $filters, int $perPage = 50): LengthAwarePaginator
    {
        $query = Place::with(['user', 'images', 'likes', 'comments', 'category', 'province'])
            ->where('is_published', true);

        if (! empty($filters['search'])) {
            $query->where('title', 'like', '%'.$filters['search'].'%');
        }

        if (! empty($filters['province_id'])) {
            $query->where('province_id', $filters['province_id']);
        }

        if (! empty($filters['priority_province_slug'])) {
            $query->leftJoin('provinces', 'places.province_id', '=', 'provinces.id')
                ->orderByRaw('CASE WHEN provinces.slug = ? THEN 0 ELSE 1 END', [$filters['priority_province_slug']])
                ->select('places.*');
        }

        if (! empty($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }

        return $query->latest()->paginate($perPage);
    }
}
