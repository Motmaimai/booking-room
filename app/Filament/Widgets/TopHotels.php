<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Hotels\HotelResource;
use App\Filament\Widgets\Concerns\UsesAdminMetrics;
use App\Models\Booking;
use App\Models\Hotel;
use App\Services\AdminMetrics;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/**
 * Bảng xếp hạng khách sạn theo GMV trong kỳ.
 */
class TopHotels extends TableWidget
{
    use UsesAdminMetrics;

    protected int | string | array $columnSpan = 'full';

    protected static ?string $heading = 'Khách sạn dẫn đầu doanh thu';

    public function table(Table $table): Table
    {
        $m = $this->metrics();
        $bookings = fn () => $m->scope(Booking::query(), 'bookings.created_at')->whereColumn('bookings.hotel_id', 'hotels.id');

        return $table
            ->description('Xếp theo GMV các đơn tạo trong '.mb_strtolower($m->label()).' ('.$m->rangeLabel().')')
            ->query(
                Hotel::query()
                    ->select('hotels.*')
                    ->with('province.translations')
                    ->addSelect([
                        'period_gmv' => $bookings()->whereIn('status', AdminMetrics::REVENUE_STATUSES)->selectRaw('COALESCE(SUM(total_price), 0)'),
                        'period_orders' => $bookings()->selectRaw('COUNT(*)'),
                        'period_cancelled' => $bookings()->where('status', Booking::STATUS_CANCELLED)->selectRaw('COUNT(*)'),
                    ])
                    ->withAvg('reviews', 'rating')
                    ->whereIn('hotels.id', $m->scope(Booking::query())->select('hotel_id'))
                    ->orderByDesc('period_gmv')
                    ->limit(5)
            )
            ->paginated(false)
            ->recordUrl(fn (Hotel $record): string => HotelResource::getUrl('view', ['record' => $record]))
            ->columns([
                TextColumn::make('rank')
                    ->label('#')
                    ->rowIndex()
                    ->weight('bold')
                    ->color('gray'),

                TextColumn::make('name')
                    ->label('Khách sạn')
                    ->weight('bold')
                    ->wrap()
                    ->description(fn (Hotel $record): ?string => $record->province?->name),

                TextColumn::make('period_orders')
                    ->label('Đơn')
                    ->numeric()
                    ->alignCenter(),

                TextColumn::make('period_gmv')
                    ->label('GMV')
                    ->formatStateUsing(fn ($state): string => AdminMetrics::money((float) $state))
                    ->weight('bold')
                    ->color('success')
                    ->alignEnd(),

                TextColumn::make('cancel_rate')
                    ->label('Tỷ lệ hủy')
                    ->state(fn (Hotel $record): float => $record->period_orders ? $record->period_cancelled / $record->period_orders * 100 : 0)
                    ->formatStateUsing(fn (float $state): string => number_format($state, 0).'%')
                    ->badge()
                    ->color(fn (float $state): string => $state >= 30 ? 'danger' : ($state >= 15 ? 'warning' : 'success'))
                    ->alignCenter(),

                TextColumn::make('reviews_avg_rating')
                    ->label('Đánh giá')
                    ->formatStateUsing(fn ($state): string => $state ? number_format((float) $state, 1, ',', '.').' ★' : '—')
                    ->placeholder('—')
                    ->color('warning')
                    ->alignCenter(),
            ])
            ->emptyStateIcon('heroicon-o-building-office-2')
            ->emptyStateHeading('Chưa có khách sạn nào phát sinh đơn')
            ->emptyStateDescription('Thử chọn kỳ báo cáo dài hơn ở bộ lọc phía trên.');
    }
}
