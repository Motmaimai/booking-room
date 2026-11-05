<?php

namespace App\Console\Commands\Telegram;

use App\Models\FavoriteItinerary;
use App\Models\FavoritePlace;
use App\Models\ItineraryComment;
use App\Models\ItineraryLike;
use App\Models\Place;
use App\Models\PlaceComment;
use App\Models\PlaceLike;
use App\Services\Telegram\Messages\CommunityMessages;
use App\Services\Telegram\TelegramNotificationService;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

/**
 * Gom lượt thích / bình luận / lưu trong khoảng thời gian thành một tin, thay vì báo từng lượt.
 */
class TelegramCommunityDigestCommand extends Command
{
    private const LAST_RUN_KEY = 'telegram:community-digest:last-run';

    protected $signature = 'telegram:community-digest {--hours=1 : Khoảng thời gian tổng hợp khi chạy lần đầu}';

    protected $description = 'Gửi tổng hợp tương tác cộng đồng (thích, bình luận, lưu) về Telegram';

    public function handle(TelegramNotificationService $telegram, CommunityMessages $messages): int
    {
        $to = CarbonImmutable::now();
        $from = CarbonImmutable::parse(Cache::get(self::LAST_RUN_KEY, $to->subHours((int) $this->option('hours'))));

        $models = [
            'place_likes' => PlaceLike::class,
            'place_comments' => PlaceComment::class,
            'favorite_places' => FavoritePlace::class,
            'itinerary_likes' => ItineraryLike::class,
            'itinerary_comments' => ItineraryComment::class,
            'favorite_itineraries' => FavoriteItinerary::class,
        ];

        $counts = array_map(fn ($model) => $model::whereBetween('created_at', [$from, $to])->count(), $models);

        Cache::forever(self::LAST_RUN_KEY, $to->toIso8601String());

        if (array_sum($counts) === 0) {
            $this->info('Không có tương tác mới.');

            return self::SUCCESS;
        }

        $top = Place::query()
            ->select('id', 'title')
            ->withCount([
                'likes' => fn ($q) => $q->whereBetween('created_at', [$from, $to]),
                'comments' => fn ($q) => $q->whereBetween('created_at', [$from, $to]),
            ])
            ->get()
            ->map(fn (Place $p) => ['title' => $p->title, 'total' => $p->likes_count + $p->comments_count])
            ->where('total', '>', 0)
            ->sortByDesc('total')
            ->take(3)
            ->values()
            ->all();

        $telegram->send($messages->engagementDigest([
            'from' => $from->format('H:i d/m'),
            'to' => $to->format('H:i d/m'),
            'counts' => $counts,
            'top' => $top,
        ]));

        $this->info('Đã xếp hàng tin tổng hợp: '.array_sum($counts).' tương tác.');

        return self::SUCCESS;
    }
}
