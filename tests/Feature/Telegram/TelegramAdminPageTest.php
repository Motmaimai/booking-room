<?php

namespace Tests\Feature\Telegram;

use App\Filament\Pages\TelegramNotifications;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\Concerns\CreatesDomainData;
use Tests\TestCase;

class TelegramAdminPageTest extends TestCase
{
    use CreatesDomainData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['telegram.enabled' => true, 'telegram.bot_token' => '111:ADMIN-SECRET', 'telegram.chats.admin' => ['-100123456']]);
    }

    public function test_page_shows_status_without_leaking_token_or_full_chat_id(): void
    {
        $this->actingAs($this->userWithRole('super_admin'))
            ->get('/admin-checkinnao/telegram-notifications')
            ->assertOk()
            ->assertSee('Đang bật')
            ->assertSee('•••••3456')
            ->assertDontSee('ADMIN-SECRET')
            ->assertDontSee('-100123456');
    }

    public function test_regular_user_cannot_open_page(): void
    {
        $this->actingAs($this->userWithRole('user'))
            ->get('/admin-checkinnao/telegram-notifications')
            ->assertForbidden();
    }

    public function test_check_bot_and_send_test_message(): void
    {
        Http::fake([
            '*/getMe' => Http::response(['ok' => true, 'result' => ['username' => 'checkinnao_bot', 'first_name' => 'CheckinNao']]),
            '*/sendMessage' => Http::response(['ok' => true, 'result' => ['message_id' => 9]]),
        ]);

        Livewire::actingAs($this->userWithRole('super_admin'))
            ->test(TelegramNotifications::class)
            ->callAction('checkBot')
            ->assertSet('bot.username', 'checkinnao_bot')
            ->callAction('sendTest', ['channel' => 'booking'])
            ->assertHasNoActionErrors();

        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/sendMessage') && $r['chat_id'] === '-100123456'
            && str_contains($r['text'], 'TIN NHẮN THỬ NGHIỆM'));
    }
}
