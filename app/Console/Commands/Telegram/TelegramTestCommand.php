<?php

namespace App\Console\Commands\Telegram;

use App\Services\Telegram\TelegramApiException;
use App\Services\Telegram\TelegramChannel;
use App\Services\Telegram\TelegramFormat as F;
use App\Services\Telegram\TelegramMessage;
use App\Services\Telegram\TelegramNotificationService;
use Illuminate\Console\Command;

class TelegramTestCommand extends Command
{
    protected $signature = 'telegram:test
        {--channel=* : Nhóm cần gửi thử (admin, booking, social, hotel, system). Mặc định: tất cả nhóm đang bật}
        {--check : Chỉ kiểm tra token / bot, không gửi tin}';

    protected $description = 'Kiểm tra kết nối Telegram Bot và gửi tin nhắn thử tới các nhóm nhận thông báo';

    public function handle(TelegramNotificationService $telegram): int
    {
        try {
            $bot = $telegram->botInfo();
            $this->info('✔ Bot hoạt động: @'.($bot['username'] ?? '?').' ('.($bot['first_name'] ?? '').')');
        } catch (TelegramApiException $e) {
            $this->error('✘ '.$e->getMessage());

            return self::FAILURE;
        }

        if (! config('telegram.enabled')) {
            $this->warn('TELEGRAM_NOTIFICATION_ENABLED=false — thông báo tự động đang tắt (tin thử vẫn được gửi).');
        }

        if ($this->option('check')) {
            return self::SUCCESS;
        }

        $channels = $this->option('channel') ?: TelegramChannel::ALL;
        $failed = false;

        foreach ($channels as $channel) {
            if (! in_array($channel, TelegramChannel::ALL, true)) {
                $this->error("Nhóm không hợp lệ: {$channel}");
                $failed = true;

                continue;
            }

            foreach ($telegram->chatIds($channel) as $chatId) {
                try {
                    $telegram->sendNow($chatId, $this->testMessage($channel));
                    $this->info("✔ [{$channel}] đã gửi tới ".TelegramNotificationService::maskChatId($chatId));
                } catch (TelegramApiException $e) {
                    $this->error("✘ [{$channel}] ".TelegramNotificationService::maskChatId($chatId).': '.$e->getMessage());
                    $failed = true;
                }
            }

            if ($telegram->chatIds($channel) === []) {
                $this->warn("[{$channel}] chưa cấu hình Chat ID");
            }
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }

    private function testMessage(string $channel): TelegramMessage
    {
        return new TelegramMessage($channel, 'telegram.test', F::lines([
            F::title('🧪', 'Tin nhắn thử nghiệm'),
            '',
            ['🌐 Ứng dụng:', config('app.name').' ('.app()->environment().')'],
            ['📣 Nhóm:', TelegramChannel::LABELS[$channel]],
            ['🕒 Thời gian:', F::now()],
        ]));
    }
}
