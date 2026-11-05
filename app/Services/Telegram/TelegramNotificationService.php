<?php

namespace App\Services\Telegram;

use App\Jobs\SendTelegramMessage;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Điểm vào duy nhất để gửi thông báo Telegram.
 *
 * - Không bao giờ gọi Telegram trong request: mọi tin được đưa vào hàng đợi (job SendTelegramMessage),
 *   và chỉ đưa vào sau khi transaction DB hiện tại commit (rollback thì không gửi).
 * - Chống gửi trùng theo dedupeKey, tôn trọng công tắc tổng / công tắc từng nhóm.
 * - Mọi lỗi ở đây đều bị chặn lại: thông báo Telegram không được làm hỏng nghiệp vụ chính.
 */
class TelegramNotificationService
{
    private const HISTORY_KEY = 'telegram:history';

    public function __construct(
        private readonly TelegramClient $client,
        private readonly Cache $cache,
    ) {}

    public function isEnabled(): bool
    {
        return (bool) config('telegram.enabled') && $this->client->isConfigured();
    }

    public function isChannelEnabled(string $channel): bool
    {
        return $this->isEnabled() && (bool) config("telegram.channels.{$channel}", false) && $this->chatIds($channel) !== [];
    }

    /**
     * Chat ID nhận của một nhóm (nhóm chưa cấu hình riêng sẽ dùng nhóm admin).
     *
     * @return array<int, string>
     */
    public function chatIds(string $channel): array
    {
        $ids = config("telegram.chats.{$channel}") ?: config('telegram.chats.admin', []);

        return array_values(array_unique(array_map('strval', $ids)));
    }

    /**
     * Đưa tin vào hàng đợi. Trả về true nếu tin đã được xếp hàng.
     */
    public function send(TelegramMessage $message): bool
    {
        try {
            if (! $this->isChannelEnabled($message->channel)) {
                return false;
            }

            if ($message->dedupeKey && ! $this->cache->add(
                'telegram:dedupe:'.$message->dedupeKey,
                true,
                $message->dedupeTtl ?? config('telegram.dedupe_ttl', 86400),
            )) {
                Log::debug('Telegram: bỏ qua tin trùng', ['event' => $message->event, 'key' => $message->dedupeKey]);

                return false;
            }

            foreach ($this->chatIds($message->channel) as $chatId) {
                SendTelegramMessage::dispatch($chatId, $message->event, $message->text(), $message->replyMarkup())
                    ->onConnection(config('telegram.queue_connection'))
                    ->onQueue(config('telegram.queue'))
                    ->afterCommit();
            }

            return true;
        } catch (Throwable $e) {
            // Không để lỗi hàng đợi / cache lan sang nghiệp vụ đang chạy
            Log::warning('Telegram: không xếp hàng được thông báo', ['event' => $message->event, 'error' => $e->getMessage()]);

            return false;
        }
    }

    /**
     * Gửi ngay (đồng bộ) — chỉ dùng cho thao tác kiểm tra từ trang quản trị / lệnh artisan.
     *
     * @return array<string, mixed>
     *
     * @throws TelegramApiException
     */
    public function sendNow(string $chatId, TelegramMessage $message): array
    {
        $result = $this->client->sendMessage($chatId, $message->text(), $message->replyMarkup());
        $this->record($message->event, $chatId, 'sent');

        return $result;
    }

    /**
     * @return array<string, mixed>
     *
     * @throws TelegramApiException
     */
    public function botInfo(): array
    {
        return $this->client->getMe();
    }

    /**
     * Lưu lịch sử gửi gần đây (trong cache) để xem trên trang quản trị.
     */
    public function record(string $event, string $chatId, string $status, ?string $error = null): void
    {
        try {
            $history = $this->cache->get(self::HISTORY_KEY, []);
            array_unshift($history, [
                'at' => now()->toIso8601String(),
                'event' => $event,
                'chat' => self::maskChatId($chatId),
                'status' => $status,
                'error' => $error,
            ]);
            $this->cache->forever(self::HISTORY_KEY, array_slice($history, 0, config('telegram.history_size', 50)));
        } catch (Throwable) {
            // Lịch sử chỉ để tham khảo
        }
    }

    /**
     * @return array<int, array{at: string, event: string, chat: string, status: string, error: ?string}>
     */
    public function history(): array
    {
        return $this->cache->get(self::HISTORY_KEY, []);
    }

    public static function maskChatId(string $chatId): string
    {
        return strlen($chatId) <= 4 ? $chatId : str_repeat('•', strlen($chatId) - 4).substr($chatId, -4);
    }
}
