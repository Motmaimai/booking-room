<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\UsesAdminMetrics;
use App\Models\Booking;
use App\Models\RoomType;
use App\Services\AdminMetrics;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * Hàng chỉ số kinh doanh: GMV, phí nền tảng, số đơn, giá trị đơn, đêm phòng, tỷ lệ hủy, công suất, ký quỹ.
 */
class StatsOverview extends BaseWidget
{
    use UsesAdminMetrics;

    protected int | string | array $columnSpan = 'full';

    protected ?string $pollingInterval = null;

    protected ?string $heading = 'Hiệu quả kinh doanh';

    protected function getColumns(): int
    {
        return 4;
    }

    public function getDescription(): ?string
    {
        $m = $this->metrics();

        return "{$m->label()} · {$m->rangeLabel()} · so với {$m->days()} ngày liền trước";
    }

    protected function getStats(): array
    {
        $m = $this->metrics();
        $revenue = fn () => Booking::query()->whereIn('status', AdminMetrics::REVENUE_STATUSES);

        // GMV & phí nền tảng
        $gmv = (float) $m->scope($revenue())->sum('total_price');
        $gmvPrev = (float) $m->scope($revenue(), previous: true)->sum('total_price');
        $fee = (float) $m->scope($revenue())->sum('platform_fee');
        $feePrev = (float) $m->scope($revenue(), previous: true)->sum('platform_fee');

        // Số đơn & tỷ lệ hủy
        $orders = $m->scope(Booking::query())->count();
        $ordersPrev = $m->scope(Booking::query(), previous: true)->count();
        $cancelled = $m->scope(Booking::query()->where('status', Booking::STATUS_CANCELLED))->count();
        $cancelledPrev = $m->scope(Booking::query()->where('status', Booking::STATUS_CANCELLED), previous: true)->count();
        $cancelRate = $orders ? $cancelled / $orders * 100 : 0;
        $cancelRatePrev = $ordersPrev ? $cancelledPrev / $ordersPrev * 100 : 0;

        // Giá trị đơn trung bình (chỉ tính đơn không hủy)
        $paidOrders = $orders - $cancelled;
        $paidOrdersPrev = $ordersPrev - $cancelledPrev;
        $aov = $paidOrders ? $gmv / $paidOrders : 0;
        $aovPrev = $paidOrdersPrev ? $gmvPrev / $paidOrdersPrev : 0;

        // Đêm phòng đã bán = số phòng × số đêm
        $roomNights = fn (bool $prev) => $m->scope($revenue(), previous: $prev)
            ->get(['rooms', 'check_in_date', 'check_out_date'])
            ->sum(fn (Booking $b) => max(1, (int) $b->rooms) * max(1, (int) $b->check_in_date?->diffInDays($b->check_out_date)));
        $nights = $roomNights(false);
        $nightsPrev = $roomNights(true);

        // Công suất phòng hôm nay
        $capacity = (int) RoomType::query()
            ->where('is_active', true)
            ->whereHas('hotel', fn ($q) => $q->where('is_active', true))
            ->sum('quantity');
        $occupied = (int) Booking::query()
            ->whereIn('status', [Booking::STATUS_CONFIRMED, Booking::STATUS_CHECKED_IN])
            ->whereDate('check_in_date', '<=', today())
            ->whereDate('check_out_date', '>', today())
            ->sum('rooms');
        $occupancy = $capacity ? min(100, $occupied / $capacity * 100) : 0;

        // Tiền ký quỹ đang giữ (đã thanh toán, chưa giải ngân cho khách sạn)
        $escrow = Booking::query()
            ->whereNotNull('paid_at')
            ->whereNull('escrow_released_at')
            ->where('status', '!=', Booking::STATUS_CANCELLED);
        $escrowAmount = (float) (clone $escrow)->sum('total_price');
        $escrowCount = (clone $escrow)->count();

        return [
            $this->stat('Tổng giá trị đặt phòng (GMV)', AdminMetrics::money($gmv), AdminMetrics::change($gmv, $gmvPrev), 'heroicon-o-banknotes')
                ->chart($m->sparkline($revenue(), aggregate: 'SUM(total_price)')),

            $this->stat('Doanh thu phí nền tảng', AdminMetrics::money($fee), AdminMetrics::change($fee, $feePrev), 'heroicon-o-building-library'),

            $this->stat('Đơn đặt phòng', AdminMetrics::number($orders), AdminMetrics::change($orders, $ordersPrev), 'heroicon-o-ticket')
                ->chart($m->sparkline(Booking::query())),

            $this->stat('Giá trị đơn trung bình', AdminMetrics::money($aov), AdminMetrics::change($aov, $aovPrev), 'heroicon-o-receipt-percent'),

            $this->stat('Đêm phòng đã bán', AdminMetrics::number($nights), AdminMetrics::change($nights, $nightsPrev), 'heroicon-o-moon'),

            $this->stat('Tỷ lệ hủy đơn', number_format($cancelRate, 1, ',', '.').'%', AdminMetrics::change($cancelRate, $cancelRatePrev), 'heroicon-o-x-circle', lowerIsBetter: true),

            Stat::make('Công suất phòng hôm nay', number_format($occupancy, 0).'%')
                ->icon('heroicon-o-home-modern')
                ->description($capacity ? AdminMetrics::number($occupied).' / '.AdminMetrics::number($capacity).' phòng đang có khách' : 'Chưa có phòng nào đang mở bán')
                ->descriptionIcon('heroicon-m-key')
                ->color($occupancy >= 70 ? 'success' : ($occupancy >= 30 ? 'warning' : 'gray')),

            Stat::make('Tiền ký quỹ đang giữ', AdminMetrics::money($escrowAmount))
                ->icon('heroicon-o-lock-closed')
                ->description($escrowCount ? AdminMetrics::number($escrowCount).' đơn đã thanh toán, chưa giải ngân' : 'Không có khoản ký quỹ nào')
                ->descriptionIcon('heroicon-m-shield-check')
                ->color($escrowCount ? 'warning' : 'gray'),
        ];
    }

    private function stat(string $label, string $value, ?float $change, string $icon, bool $lowerIsBetter = false): Stat
    {
        $trend = $this->trend($change, $lowerIsBetter);

        return Stat::make($label, $value)
            ->icon($icon)
            ->description($trend['text'])
            ->descriptionIcon($trend['icon'])
            ->color($trend['color']);
    }
}
