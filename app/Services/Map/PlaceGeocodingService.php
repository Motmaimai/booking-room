<?php

namespace App\Services\Map;

use App\Models\Place;
use App\Services\Map\Geocoding\GeocodeCandidate;
use App\Services\Map\Geocoding\Geocoder;
use App\Services\Map\Geocoding\GeocodingException;
use Illuminate\Support\Str;

/**
 * Bổ sung tọa độ cho địa điểm thiếu / sai vị trí:
 *
 *   Địa chỉ → Geocoder → ứng viên → kiểm tra (trong vùng phục vụ, đúng tỉnh, độ tin cậy) → lưu hoặc chờ duyệt
 *
 * - Case B (địa chỉ đầy đủ): tự lưu khi có đúng một ứng viên đáng tin cậy khớp tỉnh; còn lại → chờ duyệt.
 * - Case C (địa chỉ sơ sài): KHÔNG BAO GIỜ tự lưu — chỉ ghi ứng viên để quản trị viên xác nhận.
 * - Case D (không có thông tin): đánh dấu cần bổ sung, không gọi API.
 * - Không đụng tới tọa độ hợp lệ hoặc tọa độ đã được xác minh.
 */
class PlaceGeocodingService
{
    public const SAVED = 'saved';

    public const NEEDS_REVIEW = 'needs_review';

    public const FAILED = 'failed';

    public const SKIPPED = 'skipped';

    public function __construct(
        private readonly Geocoder $geocoder,
        private readonly CoordinateValidator $coordinates,
        private readonly PlaceLocationInspector $inspector,
    ) {}

    /**
     * Địa điểm có cần (và còn được phép) geocode không.
     */
    public function shouldProcess(Place $place): bool
    {
        return $place->location_status !== Place::LOCATION_VERIFIED
            && ! $this->coordinates->isValid($place->lat, $place->lng)
            && $place->geocode_attempts < config('maps.geocoding.max_attempts', 3);
    }

    /**
     * @return string Một trong SAVED | NEEDS_REVIEW | FAILED | SKIPPED
     *
     * @throws GeocodingException khi lỗi tạm thời (timeout, vượt hạn mức) — để job thử lại sau
     */
    public function geocode(Place $place): string
    {
        $place->loadMissing('province.translations');

        if (! $this->shouldProcess($place)) {
            return self::SKIPPED;
        }

        $case = $this->inspector->caseOf($place);

        if ($case === PlaceLocationInspector::CASE_NO_LOCATION) {
            return $this->mark($place, Place::LOCATION_FAILED, ['reason' => 'Không có địa chỉ hoặc tỉnh / thành để xác định vị trí.'], countAttempt: false);
        }

        $query = $case === PlaceLocationInspector::CASE_FULL_ADDRESS ? $this->addressQuery($place) : $this->nameQuery($place);

        try {
            $candidates = $this->geocoder->search($query, 5);
        } catch (GeocodingException $e) {
            if ($e->temporary) {
                $place->forceFill(['geocode_attempts' => $place->geocode_attempts + 1, 'location_checked_at' => now()])->save();

                throw $e;
            }

            return $this->mark($place, Place::LOCATION_FAILED, ['reason' => $e->getMessage(), 'query' => $query]);
        }

        // Chỉ giữ ứng viên trong vùng phục vụ và (nếu địa điểm có tỉnh) đúng tỉnh
        $inRegion = array_values(array_filter($candidates, fn (GeocodeCandidate $c) => $this->coordinates->isValid($c->lat, $c->lng)));

        // Địa chỉ mâu thuẫn với tỉnh đã chọn có thể làm truy vấn ghép rỗng: thử lại chỉ với địa chỉ.
        // Kết quả khi đó sẽ không khớp tỉnh → chuyển quản trị viên xác nhận (không tự lưu).
        if ($inRegion === [] && $case === PlaceLocationInspector::CASE_FULL_ADDRESS && $query !== ($fallback = trim($place->address).', Việt Nam')) {
            try {
                $query = $fallback;
                $candidates = $this->geocoder->search($query, 5);
            } catch (GeocodingException $e) {
                if ($e->temporary) {
                    throw $e;
                }
                $candidates = [];
            }
            $inRegion = array_values(array_filter($candidates, fn (GeocodeCandidate $c) => $this->coordinates->isValid($c->lat, $c->lng)));
        }
        $matching = array_values(array_filter($inRegion, fn (GeocodeCandidate $c) => $this->matchesProvince($place, $c)));

        if ($inRegion === []) {
            return $this->mark($place, Place::LOCATION_FAILED, ['reason' => 'Không tìm thấy vị trí phù hợp.', 'query' => $query]);
        }

        $payload = [
            'query' => $query,
            'case' => $case,
            'candidates' => array_map(fn (GeocodeCandidate $c) => $c->toArray($this->geocoder->name()), array_slice($matching ?: $inRegion, 0, 3)),
        ];

        if ($case === PlaceLocationInspector::CASE_FULL_ADDRESS && ($best = $this->confidentMatch($matching))) {
            $place->forceFill([
                'lat' => round($best->lat, 8),
                'lng' => round($best->lng, 8),
                'location_source' => Place::LOCATION_SOURCE_GEOCODED,
                'location_status' => Place::LOCATION_AUTO,
                'geocode_candidate' => [...$payload, 'chosen' => $best->toArray($this->geocoder->name())],
                'geocode_attempts' => $place->geocode_attempts + 1,
                'location_checked_at' => now(),
            ])->save();

            return self::SAVED;
        }

        $payload['reason'] = match (true) {
            $case === PlaceLocationInspector::CASE_PARTIAL => 'Địa chỉ chưa đầy đủ — cần xác nhận thủ công.',
            $matching === [] => 'Kết quả không khớp tỉnh / thành của địa điểm.',
            count($matching) > 1 => 'Có nhiều kết quả tương tự.',
            default => 'Độ tin cậy thấp.',
        };

        return $this->mark($place, Place::LOCATION_NEEDS_REVIEW, $payload);
    }

    /**
     * Tìm gợi ý vị trí cho một địa điểm bất kỳ (kể cả đã có tọa độ đáng ngờ) theo yêu cầu của quản trị viên.
     * Không bao giờ ghi đè tọa độ: chỉ lưu ứng viên và chuyển sang "chờ xác minh".
     *
     * @throws GeocodingException
     */
    public function suggest(Place $place): string
    {
        $place->loadMissing('province.translations');

        if ($place->location_status === Place::LOCATION_VERIFIED) {
            return self::SKIPPED;
        }

        $query = $this->inspector->hasFullAddress($place) ? $this->addressQuery($place) : $this->nameQuery($place);
        $candidates = array_values(array_filter(
            $this->geocoder->search($query, 5),
            fn (GeocodeCandidate $c) => $this->coordinates->isValid($c->lat, $c->lng),
        ));
        $matching = array_values(array_filter($candidates, fn (GeocodeCandidate $c) => $this->matchesProvince($place, $c)));

        if ($candidates === []) {
            return $this->mark($place, Place::LOCATION_FAILED, ['reason' => 'Không tìm thấy vị trí phù hợp.', 'query' => $query], countAttempt: false);
        }

        return $this->mark($place, Place::LOCATION_NEEDS_REVIEW, [
            'query' => $query,
            'reason' => $matching ? 'Gợi ý theo địa chỉ — cần xác nhận.' : 'Kết quả không khớp tỉnh / thành của địa điểm.',
            'candidates' => array_map(fn (GeocodeCandidate $c) => $c->toArray($this->geocoder->name()), array_slice($matching ?: $candidates, 0, 3)),
        ], countAttempt: false);
    }

    /**
     * Ứng viên duy nhất đủ tin cậy, hoặc ứng viên vượt trội rõ ràng so với ứng viên thứ hai.
     *
     * @param  array<int, GeocodeCandidate>  $matching
     */
    private function confidentMatch(array $matching): ?GeocodeCandidate
    {
        $min = (float) config('maps.geocoding.min_confidence', 0.3);
        $best = $matching[0] ?? null;

        if (! $best || $best->confidence < $min) {
            return null;
        }

        $second = $matching[1] ?? null;

        // Nhiều kết quả gần nhau (< 300 m) vẫn coi là một vị trí; cách xa nhau thì cần người xác nhận
        if ($second && $second->confidence >= $best->confidence * 0.8 && $this->distanceMeters($best, $second) > 300) {
            return null;
        }

        return $best;
    }

    private function matchesProvince(Place $place, GeocodeCandidate $candidate): bool
    {
        $province = $place->province?->name;

        if (! $province) {
            return true;
        }

        $needle = $this->normalize($province);

        return str_contains($this->normalize((string) $candidate->region), $needle)
            || str_contains($this->normalize($candidate->displayName), $needle);
    }

    private function addressQuery(Place $place): string
    {
        $province = $place->province?->name;
        $address = trim((string) $place->address);

        return collect([$address, $province && ! str_contains($this->normalize($address), $this->normalize($province)) ? $province : null, 'Việt Nam'])
            ->filter()->implode(', ');
    }

    private function nameQuery(Place $place): string
    {
        return collect([$place->title, $place->province?->name, 'Việt Nam'])->filter()->implode(', ');
    }

    private function mark(Place $place, string $status, array $details, bool $countAttempt = true): string
    {
        $place->forceFill([
            'location_status' => $status,
            'geocode_candidate' => $details,
            'geocode_attempts' => $place->geocode_attempts + ($countAttempt ? 1 : 0),
            'location_checked_at' => now(),
        ])->save();

        return $status === Place::LOCATION_NEEDS_REVIEW ? self::NEEDS_REVIEW : self::FAILED;
    }

    private function normalize(string $value): string
    {
        $value = Str::lower(Str::ascii($value));

        return trim(preg_replace(['/^(tinh|thanh pho|tp\.?)\s+/', '/\s+/'], ['', ' '], $value));
    }

    private function distanceMeters(GeocodeCandidate $a, GeocodeCandidate $b): float
    {
        $rad = M_PI / 180;
        $dLat = ($b->lat - $a->lat) * $rad;
        $dLng = ($b->lng - $a->lng) * $rad;
        $h = sin($dLat / 2) ** 2 + cos($a->lat * $rad) * cos($b->lat * $rad) * sin($dLng / 2) ** 2;

        return 6371000 * 2 * asin(min(1, sqrt($h)));
    }
}
