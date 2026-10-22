<?php

namespace App\Services\Place;

use App\Models\Province;
use Illuminate\Http\Client\Factory as HttpClient;

/**
 * Xác định tỉnh / thành của người dùng từ toạ độ GPS (reverse geocoding qua OpenStreetMap Nominatim).
 */
class ProvinceLocator
{
    public function __construct(private readonly HttpClient $http)
    {
    }

    /**
     * @return Province|null Tỉnh khớp với toạ độ, hoặc null nếu không xác định được.
     */
    public function provinceAt(float|string $lat, float|string $lng): ?Province
    {
        $data = $this->http
            ->withHeaders(['User-Agent' => 'CheckinNao/1.0'])
            ->get('https://nominatim.openstreetmap.org/reverse', [
                'lat' => $lat,
                'lon' => $lng,
                'format' => 'json',
                'accept-language' => 'vi',
            ])
            ->json();

        if (! isset($data['address'])) {
            return null;
        }

        $rawName = $data['address']['state'] ?? $data['address']['city'] ?? $data['address']['province'] ?? '';

        return $this->matchByName($rawName);
    }

    public function matchByName(string $rawName): ?Province
    {
        $haystack = mb_strtolower($this->stripPrefix($rawName));

        return Province::with('translations')->get()->first(
            fn (Province $province) => mb_stripos($haystack, mb_strtolower($this->stripPrefix($province->name))) !== false
        );
    }

    private function stripPrefix(string $name): string
    {
        return str_replace(['Tỉnh ', 'Thành phố '], '', $name);
    }
}
