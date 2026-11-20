<?php

namespace App\Services\Map;

use App\Models\Place;
use Illuminate\Support\Collection;

/**
 * Kiểm tra chất lượng vị trí của địa điểm, phân loại theo bốn trường hợp xử lý:
 *  A — có tọa độ hợp lệ (vẫn có thể "đáng ngờ": tọa độ quá tròn / trùng với nhiều địa điểm khác)
 *  B — thiếu / sai tọa độ nhưng có địa chỉ đủ chi tiết → geocode tự động được
 *  C — chỉ có tên, tỉnh hoặc địa chỉ sơ sài → chỉ tạo gợi ý cho quản trị viên
 *  D — không có thông tin vị trí dùng được → đưa vào danh sách cần bổ sung
 */
class PlaceLocationInspector
{
    public const CASE_VALID = 'A';

    public const CASE_FULL_ADDRESS = 'B';

    public const CASE_PARTIAL = 'C';

    public const CASE_NO_LOCATION = 'D';

    public function __construct(private readonly CoordinateValidator $coordinates) {}

    public function caseOf(Place $place): string
    {
        if ($this->coordinates->isValid($place->lat, $place->lng)) {
            return self::CASE_VALID;
        }

        return match (true) {
            $this->hasFullAddress($place) => self::CASE_FULL_ADDRESS,
            filled($place->province_id) || filled(trim((string) $place->address)) => self::CASE_PARTIAL,
            default => self::CASE_NO_LOCATION,
        };
    }

    /**
     * Địa chỉ đủ chi tiết để geocode: có ít nhất 2 thành phần (phân tách bằng dấu phẩy) và không chỉ là tên tỉnh.
     */
    public function hasFullAddress(Place $place): bool
    {
        $address = trim((string) $place->address);
        $parts = array_filter(array_map('trim', preg_split('/[,;\-–]/u', $address)));
        $province = $place->province?->name;

        return mb_strlen($address) >= 10
            && count($parts) >= 2
            && (! $province || mb_strtolower($address) !== mb_strtolower($province));
    }

    /**
     * Tọa độ hợp lệ nhưng ít chữ số thập phân (≤ 2, sai số hàng km) — thường là tọa độ ước lượng / gõ tay.
     */
    public function isLowPrecision(mixed $lat, mixed $lng): bool
    {
        $decimals = function ($value): int {
            $text = (string) $value;

            if (! str_contains($text, '.')) {
                return 0;
            }

            return strlen(rtrim(substr($text, strpos($text, '.') + 1), '0'));
        };

        return is_numeric($lat) && is_numeric($lng) && $decimals($lat) <= 2 && $decimals($lng) <= 2;
    }

    /**
     * Báo cáo tổng hợp toàn bộ địa điểm (đọc theo lô, không tải hết vào bộ nhớ).
     *
     * @return array{total: int, coordinates: array<string, int>, cases: array<string, int>, low_precision: array<int, string>, duplicates: array<int, array{lat: float, lng: float, ids: array<int, string>}>, by_status: array<string, int>, unpublished: int}
     */
    public function report(): array
    {
        $report = [
            'total' => 0,
            'unpublished' => 0,
            'coordinates' => array_fill_keys(array_keys(CoordinateValidator::LABELS), 0),
            'cases' => array_fill_keys([self::CASE_VALID, self::CASE_FULL_ADDRESS, self::CASE_PARTIAL, self::CASE_NO_LOCATION], 0),
            'low_precision' => [],
            'duplicates' => [],
            'by_status' => [],
        ];
        $positions = [];

        Place::query()->with('province.translations')->orderBy('id')->chunk(500, function (Collection $places) use (&$report, &$positions) {
            foreach ($places as $place) {
                $report['total']++;
                $report['unpublished'] += $place->is_published ? 0 : 1;
                $report['coordinates'][$this->coordinates->classify($place->lat, $place->lng)]++;
                $report['cases'][$this->caseOf($place)]++;
                $status = $place->location_status ?? 'unchecked';
                $report['by_status'][$status] = ($report['by_status'][$status] ?? 0) + 1;

                if ($this->coordinates->isValid($place->lat, $place->lng)) {
                    if ($this->isLowPrecision($place->lat, $place->lng)) {
                        $report['low_precision'][] = $place->id;
                    }
                    $positions[round((float) $place->lat, 5).','.round((float) $place->lng, 5)][] = $place->id;
                }
            }
        });

        foreach ($positions as $position => $ids) {
            if (count($ids) > 1) {
                [$lat, $lng] = array_map('floatval', explode(',', $position));
                $report['duplicates'][] = ['lat' => $lat, 'lng' => $lng, 'ids' => $ids];
            }
        }

        return $report;
    }
}
