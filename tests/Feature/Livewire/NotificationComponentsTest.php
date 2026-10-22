<?php

namespace Tests\Feature\Livewire;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class NotificationComponentsTest extends TestCase
{
    use RefreshDatabase;

    public function test_mark_as_read_redirects_to_action_url_and_dispatches_event(): void
    {
        $user = User::factory()->create();
        $notification = Notification::create([
            'user_id' => $user->id, 'title' => 'A', 'content' => 'B',
            'type' => Notification::TYPE_INFO, 'action_url' => '/places',
        ]);

        Livewire::actingAs($user)
            ->test('user.notifications')
            ->assertSee('A')
            ->call('markAsRead', $notification->id)
            ->assertDispatched('notification-read')
            ->assertRedirect('/places');

        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_mark_all_as_read_dispatches_only_when_something_changed(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test('user.notifications')
            ->call('markAllAsRead')
            ->assertNotDispatched('notification-read');
    }
}
