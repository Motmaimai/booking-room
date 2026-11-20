<?php

namespace App\Services\Map\Geocoding;

use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory as HttpClient;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Geocoding qua Nominatim (OpenStreetMap).
 *
 * Tuân thủ chính sách dùng Nominatim công cộng: User-Agent nhận diện ứng dụng, tối đa 1 yêu cầu / giây,
 * cache kết quả, không geocode hàng loạt trong request web. Có thể trỏ NOMINATIM_BASE_URL tới máy chủ riêng.
 *
 * Tìm trong khung vùng phục vụ (viewbox + bounded) thay vì countrycodes=vn: dữ liệu OSM gắn một số
 * đối tượng ở quần đảo Hoàng Sa với đơn vị hành chính nước khác, lọc theo mã quốc gia sẽ bỏ sót chúng.
 */
class NominatimGeocoder implements Geocoder
{
    public function __construct(
        private readonly HttpClient $http,
        private readonly Cache $cache,
    ) {}

    public function name(): string
    {
        return 'nominatim';
    }

    public function search(string $query, int $limit = 5): array
    {
        $query = trim(preg_replace('/\s+/u', ' ', $query));
        $key = 'geocode:nominatim:'.md5(mb_strtolower($query).'|'.$limit);

        if (($cached = $this->cache->get($key)) !== null) {
            return array_map(fn (array $c) => new GeocodeCandidate(...$c), $cached);
        }

        $candidates = $this->request($query, $limit);

        // Cache cả kết quả rỗng (ngắn hơn) để không hỏi lại cùng một địa chỉ liên tục
        $days = $candidates ? config('maps.geocoding.cache_days', 30) : 7;
        $this->cache->put($key, array_map(fn (GeocodeCandidate $c) => get_object_vars($c), $candidates), now()->addDays($days));

        return $candidates;
    }

    /**
     * @return array<int, GeocodeCandidate>
     */
    private function request(string $query, int $limit): array
    {
        $perSecond = max(1, (int) config('maps.geocoding.per_second', 1));

        if (RateLimiter::tooManyAttempts('geocoding:nominatim', $perSecond)) {
            $wait = RateLimiter::availableIn('geocoding:nominatim');

            // Worker / lệnh artisan: chờ lượt kế tiếp (tối đa 2 giây). Request web không bao giờ bị giữ lại.
            if (! config('maps.geocoding.wait_for_slot', app()->runningInConsole()) || $wait > 2) {
                throw GeocodingException::rateLimited($wait);
            }

            sleep(max(1, $wait));
        }
        RateLimiter::hit('geocoding:nominatim', 1);

        $region = config('maps.service_region');
        $config = config('maps.geocoding.nominatim');

        try {
            $response = $this->http
                ->withHeaders(['User-Agent' => $config['user_agent']])
                ->timeout(config('maps.geocoding.timeout', 10))
                ->get(rtrim($config['base_url'], '/').'/search', array_filter([
                    'q' => $query,
                    'format' => 'jsonv2',
                    'addressdetails' => 1,
                    'accept-language' => 'vi',
                    'limit' => $limit,
                    'viewbox' => implode(',', [$region['west'], $region['north'], $region['east'], $region['south']]),
                    'bounded' => 1,
                    'email' => $config['email'] ?? null,
                ]));
        } catch (ConnectionException) {
            throw new GeocodingException('Không kết nối được dịch vụ geocoding (timeout hoặc lỗi mạng).');
        }

        if (in_array($response->status(), [429, 503], true)) {
            throw new GeocodingException('Dịch vụ geocoding từ chối do vượt hạn mức.', true, (int) ($response->header('Retry-After') ?: 60));
        }

        if ($response->serverError()) {
            throw new GeocodingException('Dịch vụ geocoding lỗi HTTP '.$response->status().'.');
        }

        if ($response->failed()) {
            throw new GeocodingException('Dịch vụ geocoding từ chối yêu cầu (HTTP '.$response->status().').', false);
        }

        return collect($response->json() ?? [])
            ->filter(fn ($row) => isset($row['lat'], $row['lon']))
            ->map(fn (array $row) => new GeocodeCandidate(
                lat: (float) $row['lat'],
                lng: (float) $row['lon'],
                displayName: (string) ($row['display_name'] ?? ''),
                confidence: (float) ($row['importance'] ?? 0),
                region: $row['address']['state'] ?? $row['address']['city'] ?? $row['address']['province'] ?? null,
                type: isset($row['addresstype']) ? (string) $row['addresstype'] : ($row['type'] ?? null),
                bounds: isset($row['boundingbox'][3])
                    ? [(float) $row['boundingbox'][2], (float) $row['boundingbox'][0], (float) $row['boundingbox'][3], (float) $row['boundingbox'][1]]
                    : null,
            ))
            ->values()
            ->all();
    }
}
