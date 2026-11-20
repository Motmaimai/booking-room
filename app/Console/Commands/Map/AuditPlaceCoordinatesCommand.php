<?php

namespace App\Console\Commands\Map;

use App\Models\Place;
use App\Services\Map\CoordinateValidator;
use App\Services\Map\PlaceLocationInspector;
use Illuminate\Console\Command;

class AuditPlaceCoordinatesCommand extends Command
{
    protected $signature = 'places:audit-coordinates
        {--json : In kết quả dạng JSON}
        {--flag : Đánh dấu "chờ xác minh" cho địa điểm có tọa độ bất thường (không đụng vị trí đã xác minh)}';

    protected $description = 'Thống kê chất lượng tọa độ địa điểm (hợp lệ, thiếu, 0,0, đảo lat/lng, trùng, quá tròn)';

    public function handle(PlaceLocationInspector $inspector, CoordinateValidator $validator): int
    {
        $report = $inspector->report();

        if ($this->option('flag')) {
            $report['flagged'] = $this->flag($report, $validator);
        }

        if ($this->option('json')) {
            $this->line(json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

            return self::SUCCESS;
        }

        $this->info("Tổng số địa điểm: {$report['total']} (chưa công khai: {$report['unpublished']})");

        $this->table(['Tọa độ', 'Số lượng'], collect($report['coordinates'])
            ->map(fn ($count, $key) => [CoordinateValidator::LABELS[$key], $count])->values());

        $this->table(['Trường hợp xử lý', 'Số lượng'], [
            ['A — tọa độ hợp lệ', $report['cases']['A']],
            ['B — thiếu tọa độ, có địa chỉ đầy đủ (geocode tự động)', $report['cases']['B']],
            ['C — địa chỉ sơ sài / chỉ có tỉnh (cần xác nhận)', $report['cases']['C']],
            ['D — không có thông tin vị trí', $report['cases']['D']],
        ]);

        $this->line('Tọa độ hợp lệ nhưng quá tròn (≤ 2 chữ số thập phân): '.count($report['low_precision']));
        $this->line('Vị trí bị trùng giữa nhiều địa điểm: '.count($report['duplicates']).' vị trí');
        foreach ($report['duplicates'] as $dup) {
            $this->line("  • {$dup['lat']}, {$dup['lng']} — ".count($dup['ids']).' địa điểm');
        }

        if (isset($report['flagged'])) {
            $this->warn("Đã đánh dấu chờ xác minh: {$report['flagged']} địa điểm.");
        }

        return self::SUCCESS;
    }

    private function flag(array $report, CoordinateValidator $validator): int
    {
        $suspicious = collect($report['low_precision'])->merge(collect($report['duplicates'])->pluck('ids')->flatten());
        $flagged = 0;

        Place::query()
            ->where(fn ($q) => $q->whereNull('location_status')->orWhere('location_status', '!=', Place::LOCATION_VERIFIED))
            ->whereNotNull('lat')
            ->each(function (Place $place) use ($validator, $suspicious, &$flagged) {
                $class = $validator->classify($place->lat, $place->lng);

                if ($class === CoordinateValidator::VALID && ! $suspicious->contains($place->id)) {
                    return;
                }

                $place->forceFill([
                    'location_status' => Place::LOCATION_NEEDS_REVIEW,
                    'geocode_candidate' => ['reason' => $class === CoordinateValidator::VALID
                        ? 'Tọa độ quá tròn hoặc trùng với địa điểm khác.'
                        : 'Tọa độ bất thường: '.CoordinateValidator::LABELS[$class].'.'],
                    'location_checked_at' => now(),
                ])->save();
                $flagged++;
            });

        return $flagged;
    }
}
