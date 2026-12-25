<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Province;
use App\Services\Place\ProvinceLocator;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Dữ liệu dùng chung: tỉnh thành, danh mục, cấu hình bản đồ.
 */
class CatalogController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'provinces' => Province::with('translations')->get()
                ->map(fn (Province $p) => ['id' => $p->id, 'slug' => $p->slug, 'name' => $p->name])->values(),
            'categories' => Category::with('translations')->get()
                ->map(fn (Category $c) => ['id' => $c->id, 'icon' => $c->icon ?? '📍', 'name' => $c->name])->values(),
            'visit_radius_m' => config('passport.visit_radius_m'),
            // Cùng nền bản đồ và quy tắc nhãn Hoàng Sa / Trường Sa với web
            'map' => [
                'style_url' => config('maps.style_url'),
                'bounds' => config('maps.default_bounds'),
                'archipelago_zones' => array_values(config('maps.archipelago_label_zones')),
                'archipelago_labels' => json_decode((string) file_get_contents(public_path(config('maps.island_labels_url'))), true),
            ],
        ]);
    }

    /** Tỉnh tại tọa độ GPS, để điền sẵn form đăng địa điểm. */
    public function locate(Request $request, ProvinceLocator $locator): JsonResponse
    {
        $data = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
        ]);

        try {
            $province = $locator->provinceAt($data['lat'], $data['lng']);
        } catch (ConnectionException $e) {
            report($e);
            $province = null; // người dùng vẫn tự chọn tỉnh được
        }

        return response()->json(['province_id' => $province?->id]);
    }
}
