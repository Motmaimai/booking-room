<?php

namespace App\Filament\Widgets;

use Filament\Widgets\ChartWidget;
use App\Models\Booking; // Import Model Đặt phòng
use App\Models\Place;   // Import Model Bài viết Check-in/Địa điểm
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class RevenueAndEngagementChart extends ChartWidget
{
    protected ?string $heading = 'Biểu đồ tăng trưởng doanh thu & Tương tác mạng xã hội';

    // Cấu hình đổ màu sắc cho Dark Mode/Light Mode mịn hơn nếu muốn
    protected ?string $maxHeight = '300px';

    protected function getData(): array
    {
        $year = Carbon::now()->year; // Lấy năm hiện tại để thống kê

        // 1. Khởi tạo mảng dữ liệu trống cho 12 tháng (từ Tháng 1 -> Tháng 12)
        $bookingData = array_fill(1, 12, 0);
        $socialData = array_fill(1, 12, 0);

        // 2. Query tính tổng doanh thu thực tế (Đơn phòng thành công hoặc đã hoàn thành) theo từng tháng
        $monthlyRevenue = Booking::query()
            ->select(
                DB::raw('MONTH(check_in_date) as month'),
                DB::raw('SUM(total_price) as total_revenue')
            )
            ->whereYear('check_in_date', $year)
            // Lọc ra các đơn phòng mang lại dòng tiền thực tế, bỏ qua đơn pending hoặc cancelled
            ->whereIn('status', [Booking::STATUS_CONFIRMED, Booking::STATUS_CHECKED_IN, Booking::STATUS_CHECKED_OUT])
            ->groupBy(DB::raw('MONTH(check_in_date)'))
            ->pluck('total_revenue', 'month')
            ->toArray();

        // Đổ dữ liệu doanh thu vào mảng 12 tháng (Chia cho 1.000.000 để biểu đồ hiển thị đơn vị "Triệu VNĐ" cho gọn)
        foreach ($monthlyRevenue as $month => $revenue) {
            $bookingData[$month] = round($revenue / 1000000, 2);
        }

        // 3. Query tính tổng số lượng bài viết check-in địa điểm mới được đăng theo từng tháng
        $monthlyPlaces = Place::query()
            ->select(
                DB::raw('MONTH(created_at) as month'),
                DB::raw('COUNT(id) as total_posts')
            )
            ->whereYear('created_at', $year)
            ->groupBy(DB::raw('MONTH(created_at)'))
            ->pluck('total_posts', 'month')
            ->toArray();

        // Đổ dữ liệu tương tác bài đăng vào mảng 12 tháng
        foreach ($monthlyPlaces as $month => $count) {
            $socialData[$month] = $count;
        }

        // 4. Trả về cấu trúc dữ liệu hoàn thiện cung cấp cho Chart.js hiển thị
        return [
            'datasets' => [
                [
                    'label' => 'Doanh thu phòng (Triệu VNĐ)',
                    'data' => array_values($bookingData),
                    'borderColor' => '#3b82f6', // Màu xanh dương Modern đại diện cho giao dịch thương mại
                    'backgroundColor' => 'rgba(59, 130, 246, 0.1)',
                    'fill' => 'start',
                    'tension' => 0.3, // Bo tròn đường cong line chart mượt mà
                ],
                [
                    'label' => 'Bài viết check-in (Lượt)',
                    'data' => array_values($socialData),
                    'borderColor' => '#f43f5e', // Màu hồng/đỏ nổi bật đại diện cho tương tác mạng xã hội
                    'backgroundColor' => 'rgba(244, 63, 94, 0.1)',
                    'fill' => 'start',
                    'tension' => 0.3,
                ],
            ],
            'labels' => ['Th1', 'Th2', 'Th3', 'Th4', 'Th5', 'Th6', 'Th7', 'Th8', 'Th9', 'Th10', 'Th11', 'Th12'],
        ];
    }

    protected function getType(): string
    {
        return 'line'; // Giữ nguyên định dạng biểu đồ đường để phân tích xu hướng tốt nhất
    }
}
