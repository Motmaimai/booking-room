<?php

namespace App\Http\Resources\Mobile;

use App\Models\Itinerary;
use App\Models\ItineraryDay;
use App\Services\Media\ImageUploadService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;

/** @mixin Itinerary */
class ItineraryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'title' => $this->title,
            'description' => $this->description ? trim(html_entity_decode(strip_tags($this->description))) : null,
            'thumbnail' => $this->image($this->thumbnail),
            'total_days' => (int) $this->total_days,
            'author' => new UserSummaryResource($this->user),
            'likes' => (int) $this->likes_count,
            'liked' => (bool) $this->liked,
            'saved' => (bool) $this->saved,
            'url' => route('itinerary.detail', $this->slug),
            'days' => $this->whenLoaded('days', fn () => $this->days->map(fn (ItineraryDay $day) => [
                'day' => $day->day_number,
                'title' => $day->title,
                'activities' => collect($day->activities)->map(fn (array $activity) => [
                    'time' => $activity['time'] ?? null,
                    'type' => config('activities.types.'.($activity['activity_type'] ?? '').'.label'),
                    'content' => $activity['content'] ?? null,
                    'images' => collect(Arr::wrap($activity['thumbnail'] ?? []))->filter(fn ($path) => is_string($path) && $path !== '')
                        ->map(fn (string $path) => $this->image($path))->values()->all(),
                ])->values()->all(),
            ])->all()),
        ];
    }

    private function image(?string $path): ?string
    {
        return $path ? ImageUploadService::publicUrl(ImageUploadService::variantPath($path, 768)) : null;
    }
}
