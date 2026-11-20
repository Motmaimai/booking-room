<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Map\Geocoding\GeocodeCandidate;
use App\Services\Map\Geocoding\Geocoder;
use App\Services\Map\Geocoding\GeocodingException;
use Filament\Facades\Filament;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Tìm địa chỉ trong trình chọn vị trí của admin (một truy vấn mỗi lần bấm, có cache & giới hạn tần suất).
 */
class MapGeocodeController extends Controller
{
    public function __invoke(Request $request, Geocoder $geocoder): JsonResponse
    {
        abort_unless($request->user()?->canAccessPanel(Filament::getPanel('admin')), 403);

        $query = trim((string) $request->validate(['q' => ['required', 'string', 'min:3', 'max:200']])['q']);

        try {
            $candidates = $geocoder->search($query, 5);
        } catch (GeocodingException $e) {
            return response()->json(['message' => $e->getMessage()], $e->temporary ? 429 : 502);
        }

        return response()->json([
            'results' => array_map(fn (GeocodeCandidate $c) => $c->toArray($geocoder->name()), $candidates),
        ]);
    }
}
