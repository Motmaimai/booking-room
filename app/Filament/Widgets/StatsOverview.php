<?php

namespace App\Filament\Widgets;

use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use App\Models\Booking;
use App\Models\Place;
use App\Models\Itinerary;
use App\Models\User;

class StatsOverview extends BaseWidget
{
    protected function getStats(): array
    {
        return [
            Stat::make('Doanh thu đặt phòng', number_format(Booking::where('status', 'success')->sum('total_price')) . ' đ')
                ->description('Tổng doanh thu thực tế')
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->color('success'),

            Stat::make('Lượt Check-in & Địa điểm', Place::count())
                ->description('Tổng số bài viết địa điểm')
                ->descriptionIcon('heroicon-m-map-pin')
                ->color('info'),

            Stat::make('Lịch trình du lịch', Itinerary::count())
                ->description('Tổng số lộ trình chia sẻ')
                ->descriptionIcon('heroicon-m-map')
                ->color('danger'),

            Stat::make('Thành viên mới', User::where('created_at', '>=', now()->subDays(7))->count())
                ->description('Đăng ký mới trong 7 ngày qua')
                ->descriptionIcon('heroicon-m-users')
                ->color('warning'),
        ];
    }
}
