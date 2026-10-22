<?php

namespace Tests\Feature\Services;

use App\Models\FavoritePlace;
use App\Models\Notification;
use App\Models\PlaceLike;
use App\Models\User;
use App\Services\Community\PlaceEngagementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesDomainData;
use Tests\TestCase;

class PlaceEngagementServiceTest extends TestCase
{
    use CreatesDomainData, RefreshDatabase;

    public function test_like_notifies_owner_and_unlike_retracts_notification(): void
    {
        [$owner, $fan] = User::factory()->count(2)->create();
        $place = $this->makePlace($owner);
        $service = app(PlaceEngagementService::class);

        $this->assertTrue($service->toggleLike($fan, $place));
        $this->assertSame(1, PlaceLike::count());
        $notification = Notification::where('user_id', $owner->id)->sole();
        $this->assertSame('Lượt thích mới ❤️', $notification->title);
        $this->assertStringContainsString($fan->name.' đã thích bài viết của bạn', $notification->content);

        $this->assertFalse($service->toggleLike($fan, $place));
        $this->assertSame(0, PlaceLike::count());
        $this->assertSame(0, Notification::count());
    }

    public function test_second_like_within_a_day_updates_grouped_notification(): void
    {
        [$owner, $first, $second] = User::factory()->count(3)->create();
        $place = $this->makePlace($owner);
        $service = app(PlaceEngagementService::class);

        $service->toggleLike($first, $place);
        $service->toggleLike($second, $place);

        $notification = Notification::where('user_id', $owner->id)->sole();
        $this->assertStringContainsString($second->name.' và những người khác đã thích', $notification->content);
    }

    public function test_unlike_does_not_remove_other_kinds_of_notifications(): void
    {
        [$owner, $fan] = User::factory()->count(2)->create();
        $place = $this->makePlace($owner);
        $service = app(PlaceEngagementService::class);

        $service->comment($fan, $place, 'Đẹp quá!');
        $service->toggleLike($fan, $place);
        $service->toggleLike($fan, $place);

        $this->assertSame(1, Notification::where('user_id', $owner->id)->count());
    }

    public function test_owner_interacting_with_own_place_gets_no_notification(): void
    {
        $owner = User::factory()->create();
        $place = $this->makePlace($owner);
        $service = app(PlaceEngagementService::class);

        $service->toggleLike($owner, $place);
        $service->toggleFavorite($owner, $place);
        $service->comment($owner, $place, 'Ghi chú');

        $this->assertSame(0, Notification::count());
    }

    public function test_toggle_favorite_adds_and_removes(): void
    {
        [$owner, $fan] = User::factory()->count(2)->create();
        $place = $this->makePlace($owner);
        $service = app(PlaceEngagementService::class);

        $this->assertTrue($service->toggleFavorite($fan, $place));
        $this->assertSame(1, FavoritePlace::count());
        $this->assertSame('Lưu địa điểm mới 📌', Notification::sole()->title);

        $this->assertFalse($service->toggleFavorite($fan, $place));
        $this->assertSame(0, FavoritePlace::count());
        $this->assertSame(0, Notification::count());
    }

    public function test_blank_comment_is_rejected(): void
    {
        $owner = User::factory()->create();

        $this->expectException(\InvalidArgumentException::class);
        app(PlaceEngagementService::class)->comment($owner, $this->makePlace($owner), '   ');
    }
}
