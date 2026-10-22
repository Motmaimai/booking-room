<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Users\UserResource;
use App\Filament\Widgets\Concerns\UsesAdminMetrics;
use App\Models\Itinerary;
use App\Models\Place;
use App\Models\PlaceLike;
use App\Services\AdminMetrics;
use App\Models\User;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/**
 * Thành viên đóng góp nhiều nội dung và nhận nhiều lượt thích nhất trong kỳ — ứng viên cho chương trình KOC / Local Guide.
 */
class TopCreators extends TableWidget
{
    use UsesAdminMetrics;

    protected int | string | array $columnSpan = ['default' => 'full', 'xl' => 1];

    protected static ?string $heading = 'Thành viên tích cực';

    public function table(Table $table): Table
    {
        $m = $this->metrics();
        $inPeriod = fn ($q) => $m->scope($q);
        // Lượt thích nhận được trên các bài check-in của thành viên (mỗi bài mới tính bằng 3 lượt thích khi xếp hạng)
        $likesReceived = fn () => $m->scope(PlaceLike::query(), 'place_likes.created_at')
            ->join('places', 'places.id', '=', 'place_likes.place_id')
            ->whereColumn('places.user_id', 'users.id')
            ->selectRaw('COUNT(*)');

        return $table
            ->description('Bài mới và lượt thích nhận được trong kỳ')
            ->query(
                AdminMetrics::selectSum(User::query()->select('users.*'), [
                    [$m->countSub(Place::class, 'user_id', 'users.id'), 3],
                    [$m->countSub(Itinerary::class, 'user_id', 'users.id'), 3],
                    $likesReceived(),
                ], 'period_score')
                    ->withCount(['places as period_places' => $inPeriod, 'itineraries as period_itineraries' => $inPeriod])
                    ->addSelect(['period_likes' => $likesReceived()])
                    ->where(fn ($q) => $q
                        ->whereHas('places', $inPeriod)
                        ->orWhereHas('itineraries', $inPeriod)
                        ->orWhereHas('places.likes', $inPeriod))
                    ->orderByDesc('period_score')
                    ->limit(5)
            )
            ->paginated(false)
            ->recordUrl(fn (User $record): ?string => UserResource::canViewAny() ? UserResource::getUrl('view', ['record' => $record]) : null)
            ->columns([
                ImageColumn::make('avatar_url')
                    ->label('')
                    ->circular()
                    ->imageSize(32),

                TextColumn::make('name')
                    ->label('Thành viên')
                    ->weight('bold')
                    ->description(fn (User $record): string => ($record->period_places + $record->period_itineraries).' bài mới'),

                TextColumn::make('period_likes')
                    ->label('Lượt thích')
                    ->icon('heroicon-m-heart')
                    ->iconColor('danger')
                    ->numeric()
                    ->alignEnd(),
            ])
            ->emptyStateIcon('heroicon-o-user-group')
            ->emptyStateHeading('Chưa có hoạt động trong kỳ')
            ->emptyStateDescription('Thành viên đăng bài hoặc được thích sẽ hiện ở đây.');
    }
}
