<?php

namespace App\Jobs;

use App\Services\Telegram\TelegramApiException;
use App\Services\Telegram\TelegramClient;
use App\Services\Telegram\TelegramNotificationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Gửi một tin Telegram tới một chat. Tự thử lại khi Telegram lỗi tạm thời / giới hạn tần suất.
 */
class SendTelegramMessage implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries;

    public int $timeout = 30;

    /**
     * @param  array<string, mixed>|null  $replyMarkup
     */
    public function __construct(
        public readonly string $chatId,
        public readonly string $event,
        public readonly string $html,
        public readonly ?array $replyMarkup = null,
    ) {
        $this->tries = (int) config('telegram.retry.tries', 5);
    }

    /**
     * @return array<int, int>
     */
    public function backoff(): array
    {
        return config('telegram.retry.backoff', [10, 30, 60, 180]);
    }

    public function handle(TelegramClient $client, TelegramNotificationService $telegram): void
    {
        if (! config('telegram.enabled')) {
            return; // Bị tắt sau khi tin đã vào hàng đợi
        }

        try {
            $client->sendMessage($this->chatId, $this->html, $this->replyMarkup);
        } catch (TelegramApiException $e) {
            if ($e->retryAfter) {
                $this->release($e->retryAfter); // Telegram yêu cầu chờ (HTTP 429)

                return;
            }

            if ($e->isPermanent()) {
                $this->fail($e); // failed() ghi log và lịch sử

                return;
            }

            throw $e; // Lỗi tạm thời → để queue thử lại theo backoff
        }

        $this->log('info', 'sent');
        $telegram->record($this->event, $this->chatId, 'sent');
    }

    public function failed(?Throwable $e): void
    {
        $message = $e?->getMessage() ?? 'unknown';
        $this->log('error', 'Gửi thất bại sau '.$this->attempts().' lần: '.$message);
        app(TelegramNotificationService::class)->record($this->event, $this->chatId, 'failed', $message);
    }

    private function log(string $level, string $message): void
    {
        Log::{$level}('Telegram: '.$message, [
            'event' => $this->event,
            'chat' => TelegramNotificationService::maskChatId($this->chatId),
        ]);
    }
}
