<?php

namespace App\Services\Telegram;

/**
 * Một tin nhắn Telegram dạng HTML (nội dung đã được escape khi dựng bằng TelegramFormat).
 */
final class TelegramMessage
{
    /** Giới hạn độ dài tin nhắn của Telegram Bot API */
    public const MAX_LENGTH = 4096;

    /**
     * @param  array<int, array{text: string, url: string}>  $buttons
     * @param  string|null  $dedupeKey  Cùng khoá trong thời gian dedupe chỉ gửi một lần.
     */
    public function __construct(
        public readonly string $channel,
        public readonly string $event,
        public readonly string $html,
        public readonly array $buttons = [],
        public readonly ?string $dedupeKey = null,
        public readonly ?int $dedupeTtl = null,
    ) {}

    public function text(): string
    {
        if (mb_strlen($this->html) <= self::MAX_LENGTH) {
            return $this->html;
        }

        // Cắt theo dòng để không làm vỡ thẻ HTML giữa chừng
        $text = '';
        foreach (explode("\n", $this->html) as $line) {
            if (mb_strlen($text.$line."\n") > self::MAX_LENGTH - 20) {
                break;
            }
            $text .= $line."\n";
        }

        return rtrim($text)."\n…";
    }

    /**
     * @return array{inline_keyboard: array<int, array<int, array{text: string, url: string}>>}|null
     */
    public function replyMarkup(): ?array
    {
        if ($this->buttons === []) {
            return null;
        }

        return ['inline_keyboard' => array_map(fn (array $button) => [$button], $this->buttons)];
    }
}
