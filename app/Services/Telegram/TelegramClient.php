<?php

namespace App\Services\Telegram;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory as HttpClient;
use Illuminate\Http\Client\Response;

/**
 * Gọi trực tiếp Telegram Bot API chính thức (https://core.telegram.org/bots/api).
 */
class TelegramClient
{
    public function __construct(private readonly HttpClient $http) {}

    public function isConfigured(): bool
    {
        return filled(config('telegram.bot_token'));
    }

    /**
     * @param  array<string, mixed>|null  $replyMarkup
     * @return array<string, mixed> Đối tượng Message Telegram trả về
     *
     * @throws TelegramApiException
     */
    public function sendMessage(string $chatId, string $html, ?array $replyMarkup = null): array
    {
        return $this->call('sendMessage', array_filter([
            'chat_id' => $chatId,
            'text' => $html,
            'parse_mode' => 'HTML',
            'disable_web_page_preview' => true,
            'reply_markup' => $replyMarkup ? json_encode($replyMarkup, JSON_UNESCAPED_UNICODE) : null,
        ], fn ($value) => $value !== null));
    }

    /**
     * Thông tin bot — dùng để kiểm tra token còn hiệu lực.
     *
     * @return array<string, mixed>
     *
     * @throws TelegramApiException
     */
    public function getMe(): array
    {
        return $this->call('getMe');
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     *
     * @throws TelegramApiException
     */
    private function call(string $method, array $payload = []): array
    {
        if (! $this->isConfigured()) {
            throw new TelegramApiException('Chưa cấu hình TELEGRAM_BOT_TOKEN.');
        }

        try {
            $response = $this->http
                ->timeout(config('telegram.http.timeout', 10))
                ->connectTimeout(config('telegram.http.connect_timeout', 5))
                ->asForm()
                ->post($this->endpoint($method), $payload);
        } catch (ConnectionException $e) {
            // Không đưa $e->getMessage() vào vì có thể chứa URL kèm token
            throw new TelegramApiException('Không kết nối được Telegram API (timeout hoặc lỗi mạng).');
        }

        return $this->result($response);
    }

    /**
     * @return array<string, mixed>
     */
    private function result(Response $response): array
    {
        $body = $response->json() ?? [];

        if ($response->successful() && ($body['ok'] ?? false)) {
            return $body['result'] ?? [];
        }

        throw new TelegramApiException(
            'Telegram API lỗi: '.($body['description'] ?? 'HTTP '.$response->status()),
            $response->status(),
            $body['parameters']['retry_after'] ?? null,
        );
    }

    private function endpoint(string $method): string
    {
        return rtrim(config('telegram.api_base'), '/').'/bot'.config('telegram.bot_token').'/'.$method;
    }
}
