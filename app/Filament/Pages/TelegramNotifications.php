<?php

namespace App\Filament\Pages;

use App\Services\Telegram\TelegramApiException;
use App\Services\Telegram\TelegramChannel;
use App\Services\Telegram\TelegramFormat as F;
use App\Services\Telegram\TelegramMessage;
use App\Services\Telegram\TelegramNotificationService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * Trạng thái & kiểm tra Telegram Notification. Cấu hình nằm trong .env (không lưu token vào DB).
 */
class TelegramNotifications extends Page
{
    protected string $view = 'filament.pages.telegram-notifications';

    protected static string|UnitEnum|null $navigationGroup = 'Hệ thống';

    protected static ?int $navigationSort = 10;

    protected static ?string $navigationLabel = 'Thông báo Telegram';

    protected static ?string $title = 'Thông báo Telegram';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPaperAirplane;

    protected static string|BackedEnum|null $activeNavigationIcon = Heroicon::PaperAirplane;

    /** @var array<string, mixed>|null */
    public ?array $bot = null;

    public ?string $botError = null;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('checkBot')
                ->label('Kiểm tra bot')
                ->icon('heroicon-o-signal')
                ->color('gray')
                ->action(fn (TelegramNotificationService $telegram) => $this->checkBot($telegram)),

            Action::make('sendTest')
                ->label('Gửi tin thử')
                ->icon('heroicon-o-paper-airplane')
                ->schema([
                    Select::make('channel')
                        ->label('Nhóm nhận')
                        ->options(TelegramChannel::LABELS)
                        ->default(TelegramChannel::ADMIN)
                        ->required(),
                ])
                ->action(fn (array $data, TelegramNotificationService $telegram) => $this->sendTest($telegram, $data['channel'])),
        ];
    }

    public function checkBot(TelegramNotificationService $telegram): void
    {
        try {
            $this->bot = $telegram->botInfo();
            $this->botError = null;
            Notification::make()->title('Bot hoạt động: @'.($this->bot['username'] ?? '?'))->success()->send();
        } catch (TelegramApiException $e) {
            $this->bot = null;
            $this->botError = $e->getMessage();
            Notification::make()->title('Không kết nối được bot')->body($e->getMessage())->danger()->send();
        }
    }

    public function sendTest(TelegramNotificationService $telegram, string $channel): void
    {
        $chatIds = $telegram->chatIds($channel);

        if ($chatIds === []) {
            Notification::make()->title('Nhóm này chưa cấu hình Chat ID')->warning()->send();

            return;
        }

        $message = new TelegramMessage($channel, 'telegram.test', F::lines([
            F::title('🧪', 'Tin nhắn thử nghiệm'),
            '',
            ['📣 Nhóm:', TelegramChannel::LABELS[$channel]],
            ['👤 Gửi bởi:', auth()->user()?->name],
            ['🕒 Thời gian:', F::now()],
        ]));

        try {
            foreach ($chatIds as $chatId) {
                $telegram->sendNow($chatId, $message);
            }
            Notification::make()->title('Đã gửi tin thử tới '.count($chatIds).' chat')->success()->send();
        } catch (TelegramApiException $e) {
            $telegram->record('telegram.test', $chatIds[0], 'failed', $e->getMessage());
            Notification::make()->title('Gửi thất bại')->body($e->getMessage())->danger()->send();
        }
    }

    protected function getViewData(): array
    {
        $telegram = app(TelegramNotificationService::class);

        return [
            'enabled' => (bool) config('telegram.enabled'),
            'configured' => filled(config('telegram.bot_token')),
            'channels' => collect(TelegramChannel::LABELS)->map(fn ($label, $key) => [
                'label' => $label,
                'enabled' => (bool) config("telegram.channels.{$key}"),
                'own' => (bool) config("telegram.chats.{$key}"),
                'chats' => array_map([TelegramNotificationService::class, 'maskChatId'], $telegram->chatIds($key)),
            ]),
            'history' => $telegram->history(),
            'queue' => config('telegram.queue'),
        ];
    }
}
