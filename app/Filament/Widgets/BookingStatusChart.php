<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\UsesAdminMetrics;
use App\Models\Booking;
use Filament\Widgets\ChartWidget;

/**
 * Cơ cấu trạng thái các đơn tạo trong kỳ — giúp nhận ra tắc nghẽn (nhiều đơn chờ) hoặc tỷ lệ hủy cao.
 */
class BookingStatusChart extends ChartWidget
{
    use UsesAdminMetrics;

    protected ?string $heading = 'Trạng thái đơn trong kỳ';

    protected ?string $maxHeight = '300px';

    protected ?string $pollingInterval = null;

    protected int | string | array $columnSpan = ['default' => 'full', 'xl' => 1];

    private const COLORS = [
        Booking::STATUS_PENDING => '#f59e0b',
        Booking::STATUS_CONFIRMED => '#3b82f6',
        Booking::STATUS_CHECKED_IN => '#f43f5e',
        Booking::STATUS_CHECKED_OUT => '#10b981',
        Booking::STATUS_CANCELLED => '#9ca3af',
    ];

    public function getDescription(): ?string
    {
        $total = array_sum($this->counts());

        return $total ? "Tổng {$total} đơn tạo trong kỳ" : 'Chưa có đơn nào trong kỳ này.';
    }

    /** @return array<string, int> */
    private function counts(): array
    {
        $rows = $this->metrics()->scope(Booking::query())
            ->toBase()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return collect(self::COLORS)->map(fn ($c, $status) => (int) ($rows[$status] ?? 0))->all();
    }

    protected function getData(): array
    {
        $counts = $this->counts();
        $labels = Booking::getStatus();

        return [
            'datasets' => [[
                'data' => array_values($counts),
                'backgroundColor' => array_values(self::COLORS),
                'borderWidth' => 0,
            ]],
            'labels' => array_map(fn ($status) => $labels[$status] ?? $status, array_keys($counts)),
        ];
    }

    protected function getOptions(): array
    {
        return [
            'cutout' => '62%',
            'plugins' => ['legend' => ['position' => 'bottom']],
            'scales' => ['x' => ['display' => false], 'y' => ['display' => false]],
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }
}
