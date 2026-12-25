<?php

namespace App\Http\Resources\Mobile;

use App\Models\Place;
use App\Models\PlaceImage;
use App\Services\Community\PlaceVisitService;
use App\Services\Media\ImageUploadService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Cần nạp trước: user, images, province.translations, category.translations và các *_count
 * (xem MobileFeedQuery).
 *
 * @mixin Place
 */
class PlaceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $stampable = app(PlaceVisitService::class)->canBeStamped($this->resource);

        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'title' => $this->title,
            'description' => $this->description ? trim(html_entity_decode(strip_tags($this->description))) : null,
            'address' => $this->address,
            // Tọa độ nghi ngờ không được đưa lên bản đồ / chỉ đường
            'lat' => $stampable ? (float) $this->lat : null,
            'lng' => $stampable ? (float) $this->lng : null,
            'distance_m' => $this->resource->getAttribute('distance_m'),
            'province' => $this->province ? ['id' => $this->province->id, 'slug' => $this->province->slug, 'name' => $this->province->name] : null,
            'category' => $this->category ? ['id' => $this->category->id, 'icon' => $this->category->icon ?? '📍', 'name' => $this->category->name] : null,
            'images' => $this->images->sortByDesc('is_primary')->values()->map(fn (PlaceImage $image) => [
                'url' => ImageUploadService::publicUrl(ImageUploadService::variantPath($image->image, 1280)),
                'thumb' => ImageUploadService::publicUrl(ImageUploadService::variantPath($image->image, 320)),
                'ratio' => ($size = ImageUploadService::dimensions($image->image)) ? round($size[0] / $size[1], 3) : null,
            ])->all(),
            'author' => new UserSummaryResource($this->user),
            'likes' => (int) $this->likes_count,
            'comments' => (int) $this->comments_count,
            'visits' => (int) $this->visits_count,
            'liked' => (bool) $this->liked,
            'saved' => (bool) $this->saved,
            'visited' => (bool) $this->visited,
            'url' => route('place.detail', ['slug' => $this->slug]),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
