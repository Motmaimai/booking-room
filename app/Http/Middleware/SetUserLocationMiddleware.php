<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Models\Province;

class SetUserLocationMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        // Nếu đã có trong session thì bỏ qua
        if (session()->has('user_province')) {
            return $next($request);
        }

        // Lấy lat/lng từ query string (ví dụ: ?lat=10.xxx&lng=106.xxx)
        // Lưu ý: Luồng này dùng cho trường hợp bro muốn truyền tọa độ ngay từ đầu trang
        $lat = $request->query('lat');
        $lng = $request->query('lng');

        if ($lat && $lng) {
            $this->resolveAndSaveLocation($lat, $lng);
        }

        return $next($request);
    }

    private function resolveAndSaveLocation($lat, $lng)
    {
        try {
            $response = Http::withHeaders([
                'User-Agent' => 'CheckinNao/1.0'
            ])->get("https://nominatim.openstreetmap.org/reverse", [
                'lat' => $lat,
                'lon' => $lng,
                'format' => 'json',
                'accept-language' => 'vi'
            ]);

            $data = $response->json();

            if (isset($data['address'])) {
                $addr = $data['address'];
                $rawProvinceName = $addr['state'] ?? $addr['city'] ?? $addr['province'] ?? '';
                $cleanName = str_replace(['Tỉnh ', 'Thành phố '], '', $rawProvinceName);

                // Lấy danh sách tỉnh kèm translations từ Model Province
                $provinces = Province::with('translations')->get();

                foreach ($provinces as $province) {
                    $provinceLabel = $province->name; // Sử dụng Accessor name từ model Province đã hỗ trợ đa ngôn ngữ
                    $cleanProvinceLabel = str_replace(['Tỉnh ', 'Thành phố '], '', $provinceLabel);

                    // So khớp đơn giản
                    if (mb_stripos($cleanName, $cleanProvinceLabel) !== false) {
                        session(['user_province' => $province->slug]); // Hoặc $province->id tùy theo cách lưu trữ cột của bro
                        break;
                    }
                }
            }
        } catch (\Exception $e) {
            Log::error("Geocoding Middleware Error: " . $e->getMessage());
        }
    }
}
