<?php

namespace App\Services\Map;

use App\Models\Place;
use App\Services\Media\ImageUploadService;
use Illuminate\Support\Str;

/**
 * Dữ liệu popup của một marker — chỉ tải khi người dùng bấm vào marker.
 */
class PlaceSummaryQuery
{
    /**
     * @return array<string, mixed>|null null nếu địa điểm không công khai
     */
    public function find(string $placeId): ?array
    {
        $place = Place::query()
            ->select(['id', 'slug', 'title', 'address', 'description', 'lat', 'lng', 'category_id', 'province_id', 'views', 'is_published'])
            ->with(['primaryImage:id,place_id,image', 'images:id,place_id,image', 'category.translations', 'province.translations'])
            ->withCount(['likes', 'comments'])
            ->where('is_published', true)
            ->find($placeId);

        if (! $place) {
            return null;
        }

        $image = $place->primaryImage?->image ?? $place->images->first()?->image;

        return [
            'id' => $place->id,
            'title' => $place->title,
            'url' => route('place.detail', $place->slug),
            'image' => $image ? ImageUploadService::publicUrl(ImageUploadService::variantPath($image, 768)) : null,
            'address' => $place->address,
            'province' => $place->province?->name,
            'category' => $place->category?->name,
            'excerpt' => Str::limit(trim(preg_replace('/\s+/u', ' ', strip_tags((string) $place->description))), 140) ?: null,
            'likes' => $place->likes_count,
            'comments' => $place->comments_count,
            'views' => (int) $place->views,
            // CheckinNao chưa có điểm đánh giá cho địa điểm (chỉ khách sạn) → dùng lượt thích / bình luận
            'rating' => null,
        ];
    }
}
