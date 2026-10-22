<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\UsesAdminMetrics;
use App\Models\Booking;
use App\Models\FavoritePlace;
use App\Models\Itinerary;
use App\Models\ItineraryComment;
use App\Models\ItineraryLike;
use App\Models\Place;
use App\Models\PlaceComment;
use App\Models\PlaceLike;
use App\Models\Review;
use App\Models\User;
use App\Services\AdminMetrics;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * Hàng chỉ số cộng đồng: tăng trưởng thành viên, mức độ hoạt động, chuyển đổi đặt phòng, nội dung và tương tác.
 */
class CommunityStats extends BaseWidget
{
    use UsesAdminMetrics;

    protected int | string | array $columnSpan = 'full';

    protected ?string $pollingInterval = null;

    protected ?string $heading = 'Cộng đồng & tương tác';

    protected ?string $description = 'Sức khỏe mạng xã hội check-in: người dùng mới, mức độ hoạt động và nội dung được tạo ra.';

    protected function getColumns(): int
    {
        return 3;
    }

    protected function getStats(): array
    {
        $m = $this->metrics();

        // Thành viên
        $newUsers = $m->scope(User::query())->count();
        $newUsersPrev = $m->scope(User::query(), previous: true)->count();
        $totalUsers = User::query()->count();
        $active = $m->scope(User::query(), 'last_seen_at')->count();

        // Chuyển đổi: số khách có đặt phòng trong kỳ
        $bookers = fn (bool $prev) => $m->scope(Booking::query()->whereNotNull('user_id'), previous: $prev)->distinct()->count('user_id');
        $customers = $bookers(false);
        $customersPrev = $bookers(true);
        $returning = $m->scope(Booking::query()->whereNotNull('user_id'))
            ->whereIn('user_id', Booking::query()->where('created_at', '<', $m->start)->whereNotNull('user_id')->select('user_id'))
            ->distinct()
            ->count('user_id');

        // Nội dung
        $content = fn (bool $prev) => $m->scope(Place::query(), previous: $prev)->count() + $m->scope(Itinerary::query(), previous: $prev)->count();
        $posts = $content(false);
        $postsPrev = $content(true);
        $newPlaces = $m->scope(Place::query())->count();

        // Tương tác: thích, bình luận, lưu yêu thích
        $engagementModels = [PlaceLike::class, ItineraryLike::class, PlaceComment::class, ItineraryComment::class, FavoritePlace::class];
        $engagement = fn (bool $prev) => collect($engagementModels)->sum(fn ($model) => $m->scope($model::query(), previous: $prev)->count());
        $interactions = $engagement(false);
        $interactionsPrev = $engagement(true);
        $engagementSpark = collect($engagementModels)
            ->map(fn ($model) => $m->sparkline($model::query()))
            ->reduce(fn (?array $carry, array $s) => $carry ? array_map(fn ($a, $b) => $a + $b, $carry, $s) : $s);

        // Đánh giá khách sạn
        $rating = (float) $m->scope(Review::query())->avg('rating');
        $ratingPrev = (float) $m->scope(Review::query(), previous: true)->avg('rating');
        $reviews = $m->scope(Review::query())->count();

        return [
            $this->stat('Thành viên mới', AdminMetrics::number($newUsers), AdminMetrics::change($newUsers, $newUsersPrev), 'heroicon-o-user-plus')
                ->chart($m->sparkline(User::query())),

            Stat::make('Người dùng hoạt động', AdminMetrics::number($active))
                ->icon('heroicon-o-signal')
                ->description($totalUsers ? number_format($active / $totalUsers * 100, 1, ',', '.').'% trên tổng '.AdminMetrics::number($totalUsers).' thành viên' : 'Chưa có thành viên')
                ->descriptionIcon('heroicon-m-users')
                ->color('info'),

            $this->stat('Khách đặt phòng', AdminMetrics::number($customers), AdminMetrics::change($customers, $customersPrev), 'heroicon-o-shopping-bag')
                ->description(
                    ($active ? number_format(min(100, $customers / $active * 100), 1, ',', '.').'% người dùng hoạt động' : 'Chưa có người dùng hoạt động')
                    .' · '.AdminMetrics::number($returning).' khách quay lại'
                ),

            $this->stat('Bài check-in & lịch trình mới', AdminMetrics::number($posts), AdminMetrics::change($posts, $postsPrev), 'heroicon-o-camera')
                ->chart($m->sparkline(Place::query()))
                ->description(AdminMetrics::number($newPlaces).' địa điểm · '.AdminMetrics::number($posts - $newPlaces).' lịch trình · '.$this->trend(AdminMetrics::change($posts, $postsPrev))['text']),

            $this->stat('Lượt tương tác', AdminMetrics::number($interactions), AdminMetrics::change($interactions, $interactionsPrev), 'heroicon-o-heart')
                ->chart($engagementSpark),

            Stat::make('Điểm đánh giá khách sạn', $reviews ? number_format($rating, 1, ',', '.').' / 5' : '—')
                ->icon('heroicon-o-star')
                ->description($reviews
                    ? AdminMetrics::number($reviews).' đánh giá mới'.($ratingPrev ? ' · kỳ trước '.number_format($ratingPrev, 1, ',', '.') : '')
                    : 'Chưa có đánh giá trong kỳ')
                ->descriptionIcon($rating && $ratingPrev && $rating < $ratingPrev ? 'heroicon-m-arrow-trending-down' : 'heroicon-m-star')
                ->color(! $reviews ? 'gray' : ($rating >= 4 ? 'success' : ($rating >= 3 ? 'warning' : 'danger'))),
        ];
    }

    private function stat(string $label, string $value, ?float $change, string $icon): Stat
    {
        $trend = $this->trend($change);

        return Stat::make($label, $value)
            ->icon($icon)
            ->description($trend['text'])
            ->descriptionIcon($trend['icon'])
            ->color($trend['color']);
    }
}
