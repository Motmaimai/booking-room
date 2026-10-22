<?php

namespace App\Services;

use App\Models\Booking;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Tính toán các chỉ số vận hành cho dashboard quản trị.
 * Mỗi kỳ báo cáo luôn được so sánh với kỳ liền trước có cùng độ dài.
 */
class AdminMetrics
{
    public const PERIODS = [
        'today' => 'Hôm nay',
        '7d' => '7 ngày qua',
        '30d' => '30 ngày qua',
        '90d' => '90 ngày qua',
        'month' => 'Tháng này',
        'year' => 'Năm nay',
    ];

    public const DEFAULT_PERIOD = '30d';

    /** Các trạng thái đơn mang lại doanh thu (không tính đơn đã hủy). */
    public const REVENUE_STATUSES = [
        Booking::STATUS_PENDING,
        Booking::STATUS_CONFIRMED,
        Booking::STATUS_CHECKED_IN,
        Booking::STATUS_CHECKED_OUT,
    ];

    public readonly string $period;

    public readonly CarbonImmutable $start;

    public readonly CarbonImmutable $end;

    public readonly CarbonImmutable $prevStart;

    public readonly CarbonImmutable $prevEnd;

    public function __construct(?string $period = null)
    {
        $this->period = array_key_exists((string) $period, self::PERIODS) ? $period : self::DEFAULT_PERIOD;

        $now = CarbonImmutable::now();
        $this->end = $now->endOfDay();
        $this->start = match ($this->period) {
            'today' => $now->startOfDay(),
            '7d' => $now->subDays(6)->startOfDay(),
            '90d' => $now->subDays(89)->startOfDay(),
            'month' => $now->startOfMonth(),
            'year' => $now->startOfYear(),
            default => $now->subDays(29)->startOfDay(),
        };

        $days = $this->days();
        $this->prevEnd = $this->start->subSecond();
        $this->prevStart = $this->start->subDays($days);
    }

    public static function fromFilters(?array $filters): self
    {
        return new self($filters['period'] ?? null);
    }

    public function label(): string
    {
        return self::PERIODS[$this->period];
    }

    public function rangeLabel(): string
    {
        return $this->start->isSameDay($this->end)
            ? $this->start->format('d/m/Y')
            : $this->start->format('d/m/Y').' – '.$this->end->format('d/m/Y');
    }

    public function days(): int
    {
        return (int) $this->start->diffInDays($this->end->startOfDay()) + 1;
    }

    /**
     * Phần trăm thay đổi so với kỳ trước; null khi kỳ trước bằng 0 (không so sánh được).
     */
    public static function change(float | int $current, float | int $previous): ?float
    {
        if ((float) $previous === 0.0) {
            return null;
        }

        return round(($current - $previous) / $previous * 100, 1);
    }

    /**
     * Áp khoảng thời gian (kỳ hiện tại hoặc kỳ trước) lên truy vấn.
     */
    public function scope(Builder $query, string $column = 'created_at', bool $previous = false): Builder
    {
        return $query->whereBetween($column, $previous ? [$this->prevStart, $this->prevEnd] : [$this->start, $this->end]);
    }

    /**
     * Truy vấn con đếm bản ghi trong kỳ của bảng con gắn với bảng ngoài (dùng cho addSelect / xếp hạng).
     */
    public function countSub(string $model, string $foreignKey, string $outerKey): Builder
    {
        $table = (new $model)->getTable();

        return $this->scope($model::query(), "{$table}.created_at")
            ->whereColumn("{$table}.{$foreignKey}", $outerKey)
            ->selectRaw('COUNT(*)');
    }

    /**
     * Thêm cột điểm = tổng (có trọng số) các truy vấn con, tránh tham chiếu alias trong biểu thức ORDER BY.
     *
     * @param  array<int, Builder|array{0: Builder, 1: int}>  $subs  Truy vấn con, hoặc [truy vấn con, trọng số].
     */
    public static function selectSum(Builder $query, array $subs, string $alias): Builder
    {
        $parts = collect($subs)->map(fn ($sub) => is_array($sub) ? $sub : [$sub, 1]);
        $sql = $parts->map(fn (array $p) => '('.$p[0]->toSql().')'.($p[1] !== 1 ? ' * '.(int) $p[1] : ''))->join(' + ');
        $bindings = $parts->flatMap(fn (array $p) => $p[0]->getBindings())->all();

        return $query->selectRaw("{$sql} as {$alias}", $bindings);
    }

    /**
     * Gom số liệu theo ngày rồi chia thành các mốc (ngày / tuần / tháng) tùy độ dài kỳ.
     *
     * @return array{labels: array<int, string>, values: array<int, float>}
     */
    public function series(Builder $query, string $column = 'created_at', string $aggregate = 'COUNT(*)'): array
    {
        if ($this->days() === 1) {
            return $this->hourlySeries($query, $column, $aggregate);
        }

        $daily = $this->scope(clone $query, $column)
            ->toBase()
            ->selectRaw("DATE({$column}) as d, {$aggregate} as v")
            ->groupBy(DB::raw("DATE({$column})"))
            ->pluck('v', 'd')
            ->map(fn ($v) => (float) $v);

        $buckets = [];
        foreach (CarbonPeriod::create($this->start, '1 day', $this->end->startOfDay()) as $day) {
            [$key, $label] = $this->bucket($day);
            $buckets[$key] ??= ['label' => $label, 'value' => 0.0];
            $buckets[$key]['value'] += $daily[$day->format('Y-m-d')] ?? 0;
        }

        return [
            'labels' => array_column($buckets, 'label'),
            'values' => array_map(fn ($v) => round($v, 2), array_column($buckets, 'value')),
        ];
    }

    /**
     * Kỳ "Hôm nay": gom theo giờ trong PHP (tránh hàm giờ khác nhau giữa MySQL / SQLite).
     *
     * @return array{labels: array<int, string>, values: array<int, float>}
     */
    private function hourlySeries(Builder $query, string $column, string $aggregate): array
    {
        $value = preg_match('/^SUM\((.+)\)$/i', $aggregate, $match) ? $match[1] : '1';
        $rows = $this->scope(clone $query, $column)->toBase()->selectRaw("{$column} as t, {$value} as v")->get();

        $hours = array_fill(0, (int) now()->format('G') + 1, 0.0);
        foreach ($rows as $row) {
            $hour = (int) CarbonImmutable::parse($row->t)->format('G');
            if (isset($hours[$hour])) {
                $hours[$hour] += (float) $row->v;
            }
        }

        return [
            'labels' => array_map(fn ($h) => sprintf('%02dh', $h), array_keys($hours)),
            'values' => array_map(fn ($v) => round($v, 2), array_values($hours)),
        ];
    }

    /** Giá trị cho sparkline trong thẻ chỉ số (tối đa 30 điểm gần nhất). */
    public function sparkline(Builder $query, string $column = 'created_at', string $aggregate = 'COUNT(*)'): array
    {
        $values = $this->series($query, $column, $aggregate)['values'];

        return count($values) > 1 ? array_slice($values, -30) : [0, ...$values];
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function bucket(\DateTimeInterface $day): array
    {
        $day = CarbonImmutable::instance($day);
        $days = $this->days();

        if ($days <= 31) {
            return [$day->format('Y-m-d'), $day->format('d/m')];
        }

        if ($days <= 120) {
            $week = $day->startOfWeek();

            return [$week->format('Y-m-d'), $week->format('d/m')];
        }

        return [$day->format('Y-m'), 'Th'.$day->format('n')];
    }

    public static function money(float | int $amount): string
    {
        $amount = (float) $amount;

        return match (true) {
            abs($amount) >= 1_000_000_000 => rtrim(rtrim(number_format($amount / 1_000_000_000, 2, ',', '.'), '0'), ',').' tỷ',
            abs($amount) >= 1_000_000 => rtrim(rtrim(number_format($amount / 1_000_000, 1, ',', '.'), '0'), ',').' tr',
            default => number_format($amount, 0, ',', '.').' đ',
        };
    }

    public static function number(float | int $value): string
    {
        return number_format((float) $value, 0, ',', '.');
    }
}
