<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Map\MapPlacesRequest;
use App\Models\Province;
use App\Services\Map\MapPlaceQuery;
use App\Services\Map\PlaceSummaryQuery;
use App\Services\Map\ProvinceBoundsService;
use Illuminate\Http\JsonResponse;

/**
 * Dữ liệu công khai cho bản đồ khám phá trên trang chủ.
 */
class DiscoveryMapController extends Controller
{
    public function places(MapPlacesRequest $request, MapPlaceQuery $places): JsonResponse
    {
        return response()
            ->json($places->features(
                $request->bbox(),
                $request->safe()->only(['province_id', 'category_id', 'q']),
                $request->filled('zoom') ? (float) $request->input('zoom') : null,
            ))
            ->header('Cache-Control', 'public, max-age=60');
    }

    public function show(string $place, PlaceSummaryQuery $summaries): JsonResponse
    {
        $summary = $summaries->find($place);

        abort_unless($summary, 404);

        return response()->json($summary)->header('Cache-Control', 'public, max-age=300');
    }

    public function provinceBounds(Province $province, ProvinceBoundsService $bounds): JsonResponse
    {
        $result = $bounds->for($province);

        return response()->json([
            'province_id' => $province->id,
            'name' => $province->name,
            'bounds' => $result['bounds'] ?? null,
            'source' => $result['source'] ?? null,
        ]);
    }
}
