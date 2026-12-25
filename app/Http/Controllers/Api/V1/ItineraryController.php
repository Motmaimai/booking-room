<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Mobile\ItineraryResource;
use App\Models\Itinerary;
use App\Services\Community\ItineraryEngagementService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ItineraryController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        return ItineraryResource::collection($this->published($request)->latest()->simplePaginate(10));
    }

    public function show(Request $request, string $slug): ItineraryResource
    {
        $itinerary = $this->published($request)->with('days')->where('slug', $slug)->firstOrFail();
        Itinerary::whereKey($itinerary->id)->toBase()->increment('views');

        return new ItineraryResource($itinerary);
    }

    public function like(Request $request, string $slug, ItineraryEngagementService $engagement): JsonResponse
    {
        $itinerary = $this->published($request)->where('slug', $slug)->firstOrFail();

        return response()->json([
            'liked' => $engagement->toggleLike($request->user(), $itinerary),
            'likes' => $itinerary->likes()->count(),
        ]);
    }

    public function save(Request $request, string $slug, ItineraryEngagementService $engagement): JsonResponse
    {
        $itinerary = $this->published($request)->where('slug', $slug)->firstOrFail();

        return response()->json(['saved' => $engagement->toggleFavorite($request->user(), $itinerary)]);
    }

    private function published(Request $request): Builder
    {
        $mine = fn (Builder $q) => $q->where('user_id', $request->user('sanctum')?->id);

        return Itinerary::query()->where('is_published', true)->with('user')->withCount('likes')
            ->withExists(['likes as liked' => $mine, 'favoriteItineraries as saved' => $mine]);
    }
}
