<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\UsesAdminMetrics;
use App\Models\Booking;
use App\Services\AdminMetrics;
use Filament\Widgets\ChartWidget;

/**
 * Xu hướng GMV (cột, triệu đồng) và số đơn đặt phòng (đường) theo kỳ báo cáo.
 */
class RevenueAndEngagementChart extends ChartWidget
{
    use UsesAdminMetrics;

    protected ?string $heading = 'Doanh thu & đơn đặt phòng';

    protected ?string $maxHeight = '300px';

    protected ?string $pollingInterval = null;

    protected int | string | array $columnSpan = ['default' => 'full', 'xl' => 2];

    public function getDescription(): ?string
    {
        $m = $this->metrics();
        $empty = ! $m->scope(Booking::query())->exists();

        return $empty
            ? 'Chưa có đơn đặt phòng nào trong '.mb_strtolower($m->label()).'.'
            : 'GMV (triệu đồng, không tính đơn hủy) và số đơn mới · '.$m->rangeLabel();
    }

    protected function getData(): array
    {
        $m = $this->metrics();
        $gmv = $m->series(Booking::query()->whereIn('status', AdminMetrics::REVENUE_STATUSES), aggregate: 'SUM(total_price)');
        $orders = $m->series(Booking::query());

        return [
            'datasets' => [
                [
                    'type' => 'bar',
                    'label' => 'GMV (triệu đ)',
                    'data' => array_map(fn ($v) => round($v / 1_000_000, 2), $gmv['values']),
                    'backgroundColor' => 'rgba(244, 63, 94, 0.75)',
                    'borderRadius' => 6,
                    'maxBarThickness' => 28,
                    'yAxisID' => 'y',
                    'order' => 2,
                ],
                [
                    'type' => 'line',
                    'label' => 'Đơn đặt phòng',
                    'data' => $orders['values'],
                    'borderColor' => '#0d9488',
                    'backgroundColor' => '#0d9488',
                    'pointRadius' => 3,
                    'tension' => 0.35,
                    'yAxisID' => 'y1',
                    'order' => 1,
                ],
            ],
            'labels' => $gmv['labels'],
        ];
    }

    protected function getOptions(): array
    {
        return [
            'interaction' => ['mode' => 'index', 'intersect' => false],
            'plugins' => ['legend' => ['position' => 'bottom']],
            'scales' => [
                'y' => ['beginAtZero' => true, 'position' => 'left', 'title' => ['display' => true, 'text' => 'Triệu đ']],
                'y1' => ['beginAtZero' => true, 'position' => 'right', 'grid' => ['drawOnChartArea' => false], 'ticks' => ['precision' => 0], 'title' => ['display' => true, 'text' => 'Đơn']],
            ],
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
