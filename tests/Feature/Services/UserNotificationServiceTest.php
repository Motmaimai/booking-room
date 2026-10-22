<?php

namespace Tests\Feature\Services;

use App\Models\Notification;
use App\Models\User;
use App\Services\Notification\UserNotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserNotificationServiceTest extends TestCase
{
    use RefreshDatabase;

    private function notify(?User $user, array $attributes = []): Notification
    {
        return Notification::create([
            'user_id' => $user?->id,
            'title' => 'Tiêu đề',
            'content' => 'Nội dung',
            'type' => Notification::TYPE_INFO,
            ...$attributes,
        ]);
    }

    public function test_user_sees_own_and_broadcast_notifications_only(): void
    {
        [$me, $other] = User::factory()->count(2)->create();
        $mine = $this->notify($me);
        $broadcast = $this->notify(null);
        $this->notify($other);

        $service = app(UserNotificationService::class);

        $this->assertEqualsCanonicalizing([$mine->id, $broadcast->id], $service->latest($me)->pluck('id')->all());
        $this->assertSame(2, $service->unreadCount($me));
        $this->assertSame(0, $service->unreadCount(null));
    }

    public function test_mark_as_read_ignores_notifications_of_other_users(): void
    {
        [$me, $other] = User::factory()->count(2)->create();
        $foreign = $this->notify($other);

        $this->assertNull(app(UserNotificationService::class)->markAsRead($me, $foreign->id));
        $this->assertNull($foreign->fresh()->read_at);
    }

    public function test_mark_as_read_reports_whether_state_changed(): void
    {
        $me = User::factory()->create();
        $notification = $this->notify($me);
        $service = app(UserNotificationService::class);

        $this->assertTrue($service->markAsRead($me, $notification->id)->wasChanged('read_at'));
        $this->assertFalse($service->markAsRead($me, $notification->id)->wasChanged('read_at'));
    }

    public function test_mark_all_as_read_returns_number_of_updated_rows(): void
    {
        [$me, $other] = User::factory()->count(2)->create();
        $this->notify($me);
        $this->notify(null);
        $foreign = $this->notify($other);

        $this->assertSame(2, app(UserNotificationService::class)->markAllAsRead($me));
        $this->assertNull($foreign->fresh()->read_at);
    }
}
