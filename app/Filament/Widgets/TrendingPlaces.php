<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Places\PlaceResource;
use App\Filament\Widgets\Concerns\UsesAdminMetrics;
use App\Models\FavoritePlace;
use App\Models\Place;
use App\Models\PlaceComment;
use App\Models\PlaceLike;
use App\Services\AdminMetrics;
use Filament\Actions\Action;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/**
 * Địa điểm check-in được cộng đồng tương tác nhiều nhất trong kỳ (thích + bình luận + lưu).
 */
class TrendingPlaces extends TableWidget
{
    use UsesAdminMetrics;

    protected int | string | array $columnSpan = 'full';

    protected static ?string $heading = 'Địa điểm check-in đang hot';

    public function table(Table $table): Table
    {
        $m = $this->metrics();
        $inPeriod = fn ($q) => $m->scope($q);

        return $table
            ->description('Xếp theo tổng lượt thích, bình luận và lưu trong '.mb_strtolower($m->label()))
            ->query(
                AdminMetrics::selectSum(Place::query()->select('places.*'), [
                    $m->countSub(PlaceLike::class, 'place_id', 'places.id'),
                    $m->countSub(PlaceComment::class, 'place_id', 'places.id'),
                    $m->countSub(FavoritePlace::class, 'place_id', 'places.id'),
                ], 'period_score')
                    ->with(['primaryImage', 'user', 'province.translations'])
                    ->withCount([
                        'likes as period_likes' => $inPeriod,
                        'comments as period_comments' => $inPeriod,
                        'favoritePlaces as period_saves' => $inPeriod,
                    ])
                    ->where('is_published', true)
                    ->where(fn ($q) => $q
                        ->whereHas('likes', $inPeriod)
                        ->orWhereHas('comments', $inPeriod)
                        ->orWhereHas('favoritePlaces', $inPeriod))
                    ->orderByDesc('period_score')
                    ->orderByDesc('views')
                    ->limit(5)
            )
            ->paginated(false)
            ->recordUrl(fn (Place $record): string => PlaceResource::getUrl('view', ['record' => $record]))
            ->columns([
                TextColumn::make('rank')
                    ->label('#')
                    ->rowIndex()
                    ->weight('bold')
                    ->color('gray'),

                ImageColumn::make('primaryImage.image')
                    ->label('Ảnh')
                    ->disk('public')
                    ->square()
                    ->defaultImageUrl(asset('images/default/default-cover-photo.png')),

                TextColumn::make('title')
                    ->label('Địa điểm')
                    ->weight('bold')
                    ->wrap()
                    ->description(fn (Place $record): string => collect([$record->province?->name, $record->user?->name ? 'bởi '.$record->user->name : null])->filter()->join(' · ')),

                TextColumn::make('period_likes')->label('Thích')->icon('heroicon-m-heart')->iconColor('danger')->numeric()->alignCenter(),
                TextColumn::make('period_comments')->label('Bình luận')->icon('heroicon-m-chat-bubble-left')->iconColor('info')->numeric()->alignCenter(),
                TextColumn::make('period_saves')->label('Lưu')->icon('heroicon-m-bookmark')->iconColor('warning')->numeric()->alignCenter(),
                TextColumn::make('views')->label('Tổng lượt xem')->numeric()->color('gray')->alignEnd(),
            ])
            ->recordActions([
                Action::make('open')
                    ->label('Xem trên web')
                    ->icon('heroicon-m-arrow-top-right-on-square')
                    ->color('gray')
                    ->size('sm')
                    ->url(fn (Place $record): string => route('place.detail', $record->slug))
                    ->openUrlInNewTab(),
            ])
            ->emptyStateIcon('heroicon-o-map')
            ->emptyStateHeading('Chưa có tương tác nào trong kỳ')
            ->emptyStateDescription('Địa điểm đã duyệt được thích, bình luận hoặc lưu sẽ xuất hiện ở đây.');
    }
}
