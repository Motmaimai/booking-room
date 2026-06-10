<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;
use App\Filament\Widgets\StatsOverview;
use App\Filament\Widgets\RevenueAndEngagementChart;
use App\Filament\Widgets\LatestSocialPosts;
use App\Filament\Widgets\LatestBookings;

class AdminDashboard extends Page
{
    protected string $view = 'filament.pages.admin-dashboard';

    /**
     * Đăng ký các widget hiển thị lên trên Dashboard
     */
    public function getHeaderWidgets(): array
    {
        return [
            StatsOverview::class,     // Hàng 1: Thống kê tổng số
            RevenueAndEngagementChart::class,   // Hàng 2: Biểu đồ trực quan
            LatestBookings::class,              // Hàng 3 (Trái): Đơn đặt phòng mới
            LatestSocialPosts::class,           // Hàng 3 (Phải): Các bài check-in MXH mới
        ];
    }

    public function getFooterWidgets(): array
    {
        return [
            // Có thể thêm widget báo cáo chi tiết ở chân trang nếu cần
        ];
    }

    /**
     * Định cấu hình Responsive chia cột của Dashboard
     */
    public function getColumns(): int | array
    {
        return [
            'sm' => 1,
            'md' => 2,
            'xl' => 3, // Giữ cấu hình chuẩn của bạn giúp bố cục co giãn mượt mà
        ];
    }
}
