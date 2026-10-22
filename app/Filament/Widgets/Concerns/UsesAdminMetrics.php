<?php

namespace App\Filament\Widgets\Concerns;

use App\Services\AdminMetrics;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

/**
 * Dùng chung cho các widget dashboard: đọc kỳ báo cáo từ bộ lọc trang
 * và định dạng mức tăng / giảm so với kỳ trước.
 */
trait UsesAdminMetrics
{
    use InteractsWithPageFilters;

    protected function metrics(): AdminMetrics
    {
        return AdminMetrics::fromFilters($this->pageFilters);
    }

    /**
     * @param  bool  $lowerIsBetter  Đảo màu cho chỉ số "càng thấp càng tốt" (vd: tỷ lệ hủy).
     * @return array{text: string, icon: string, color: string}
     */
    protected function trend(?float $change, bool $lowerIsBetter = false): array
    {
        if ($change === null) {
            return ['text' => 'Chưa có dữ liệu kỳ trước', 'icon' => 'heroicon-m-minus', 'color' => 'gray'];
        }

        if ($change == 0) {
            return ['text' => 'Không đổi so với kỳ trước', 'icon' => 'heroicon-m-minus', 'color' => 'gray'];
        }

        $up = $change > 0;
        $good = $lowerIsBetter ? ! $up : $up;

        return [
            'text' => ($up ? '+' : '').number_format($change, 1, ',', '.').'% so với kỳ trước',
            'icon' => $up ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down',
            'color' => $good ? 'success' : 'danger',
        ];
    }
}
