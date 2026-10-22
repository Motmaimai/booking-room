<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\UsesAdminMetrics;
use App\Models\Itinerary;
use App\Models\ItineraryComment;
use App\Models\ItineraryLike;
use App\Models\Place;
use App\Models\PlaceComment;
use App\Models\PlaceLike;
use App\Models\User;
use Filament\Widgets\ChartWidget;

/**
 * Tăng trưởng cộng đồng: thành viên mới, nội dung mới và lượt tương tác theo thời gian.
 */
class CommunityGrowthChart extends ChartWidget
{
    use UsesAdminMetrics;

    protected ?string $heading = 'Tăng trưởng cộng đồng';

    protected ?string $description = 'Thành viên mới, bài check-in, lịch trình và lượt thích / bình luận.';

    protected ?string $maxHeight = '300px';

    protected ?string $pollingInterval = null;

    protected int | string | array $columnSpan = ['default' => 'full', 'xl' => 2];

    protected function getData(): array
    {
        $m = $this->metrics();
        $users = $m->series(User::query());
        $sum = fn (array $models) => collect($models)
            ->map(fn ($model) => $m->series($model::query())['values'])
            ->reduce(fn (?array $carry, array $s) => $carry ? array_map(fn ($a, $b) => $a + $b, $carry, $s) : $s);

        $line = fn (string $label, array $data, string $color, bool $dashed = false) => [
            'label' => $label,
            'data' => $data,
            'borderColor' => $color,
            'backgroundColor' => $color,
            'pointRadius' => 2,
            'tension' => 0.35,
            'borderDash' => $dashed ? [6, 4] : [],
        ];

        return [
            'datasets' => [
                $line('Thành viên mới', $users['values'], '#6366f1'),
                $line('Bài check-in mới', $m->series(Place::query())['values'], '#f43f5e'),
                $line('Lịch trình mới', $m->series(Itinerary::query())['values'], '#0d9488'),
                $line('Lượt thích & bình luận', $sum([PlaceLike::class, ItineraryLike::class, PlaceComment::class, ItineraryComment::class]), '#f59e0b', true),
            ],
            'labels' => $users['labels'],
        ];
    }

    protected function getOptions(): array
    {
        return [
            'interaction' => ['mode' => 'index', 'intersect' => false],
            'plugins' => ['legend' => ['position' => 'bottom']],
            'scales' => ['y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]]],
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
