<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\ActionCenter;
use App\Filament\Widgets\BookingStatusChart;
use App\Filament\Widgets\CommunityGrowthChart;
use App\Filament\Widgets\CommunityStats;
use App\Filament\Widgets\LatestBookings;
use App\Filament\Widgets\LatestSocialPosts;
use App\Filament\Widgets\RevenueAndEngagementChart;
use App\Filament\Widgets\StatsOverview;
use App\Filament\Widgets\TopCreators;
use App\Filament\Widgets\TopHotels;
use App\Filament\Widgets\TrendingPlaces;
use App\Services\AdminMetrics;
use BackedEnum;
use Filament\Forms\Components\ToggleButtons;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;

class AdminDashboard extends Page
{
    use HasFiltersForm;

    protected string $view = 'filament.pages.admin-dashboard';

    protected static ?string $title = 'Tổng quan vận hành';

    protected static ?string $navigationLabel = 'Tổng quan';

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-presentation-chart-line';

    protected static string | BackedEnum | null $activeNavigationIcon = 'heroicon-s-presentation-chart-line';

    protected static ?int $navigationSort = -2;

    public function getSubheading(): ?string
    {
        $metrics = AdminMetrics::fromFilters($this->filters);

        return "Số liệu {$metrics->label()} ({$metrics->rangeLabel()}) · cập nhật lúc ".now()->format('H:i d/m/Y');
    }

    /**
     * Bộ lọc kỳ báo cáo — mọi widget phụ thuộc kỳ sẽ tự tính lại khi đổi.
     */
    public function filtersForm(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                ToggleButtons::make('period')
                    ->label('Kỳ báo cáo')
                    ->options(AdminMetrics::PERIODS)
                    ->default(AdminMetrics::DEFAULT_PERIOD)
                    ->inline(),
            ]);
    }

    /**
     * Thứ tự hiển thị: việc cần xử lý → kinh doanh → cộng đồng → hoạt động mới nhất.
     */
    public function getWidgets(): array
    {
        return [
            ActionCenter::class,               // Việc tồn đọng của đội vận hành
            StatsOverview::class,              // Chỉ số kinh doanh
            RevenueAndEngagementChart::class,  // Xu hướng GMV & đơn (2/3)
            BookingStatusChart::class,         // Cơ cấu trạng thái đơn (1/3)
            TopHotels::class,                  // Bảng xếp hạng khách sạn
            CommunityStats::class,             // Chỉ số cộng đồng
            CommunityGrowthChart::class,       // Tăng trưởng cộng đồng (2/3)
            TopCreators::class,                // Thành viên tích cực (1/3)
            TrendingPlaces::class,             // Địa điểm đang hot
            LatestBookings::class,             // Đơn đặt phòng mới nhất (xử lý nhanh)
            LatestSocialPosts::class,          // Bài check-in mới nhất (duyệt nhanh)
        ];
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            EmbeddedSchema::make('filtersForm'),
            Grid::make($this->getColumns())
                ->schema(fn (): array => $this->getWidgetsSchemaComponents($this->getWidgets())),
        ]);
    }

    /**
     * Định cấu hình Responsive chia cột của Dashboard
     */
    public function getColumns(): int | array
    {
        return [
            'default' => 1,
            'xl' => 3,
        ];
    }
}
