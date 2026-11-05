<?php

namespace App\Services\Telegram;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Tiện ích dựng nội dung HTML an toàn cho Telegram (escape, định dạng tiền / ngày, nút bấm).
 */
final class TelegramFormat
{
    public static function e(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * Ghép các dòng "nhãn: giá trị" (nhãn in đậm, giá trị được escape); bỏ qua dòng có giá trị rỗng.
     * Dòng là chuỗi thì giữ nguyên (đã là HTML). Nhãn là chuỗi cố định trong code, không chứa dữ liệu người dùng.
     *
     * @param  array<int, string|array{0: string, 1: mixed}|null>  $lines
     */
    public static function lines(array $lines): string
    {
        return collect($lines)
            ->filter(fn ($line) => $line !== null && (! is_array($line) || filled($line[1])))
            ->map(fn ($line) => is_array($line) ? '<b>'.$line[0].'</b> '.self::e($line[1]) : $line)
            ->implode("\n");
    }

    public static function title(string $emoji, string $text): string
    {
        return $emoji.' <b>'.self::e(Str::upper($text)).'</b>';
    }

    public static function section(string $text): string
    {
        return "\n<b>".self::e($text).'</b>';
    }

    public static function money(float|int|string|null $amount): string
    {
        return number_format((float) $amount, 0, ',', '.').' VNĐ';
    }

    public static function date(CarbonInterface|string|null $date, string $format = 'd/m/Y'): ?string
    {
        return $date ? Carbon::parse($date)->timezone(config('app.timezone'))->format($format) : null;
    }

    public static function now(): string
    {
        return now()->format('H:i d/m/Y');
    }

    public static function excerpt(?string $text, int $limit = 160): ?string
    {
        $text = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $text)));

        return $text === '' ? null : Str::limit($text, $limit);
    }

    /**
     * Nút mở link; trả về null nếu URL không dùng được trong Telegram (localhost, IP nội bộ, không phải http/https).
     *
     * @return array{text: string, url: string}|null
     */
    public static function button(string $text, ?string $url): ?array
    {
        if (! $url || ! preg_match('#^https?://#i', $url)) {
            return null;
        }

        if (config('telegram.public_urls_only', true)) {
            $host = parse_url($url, PHP_URL_HOST) ?: '';
            $isLocal = in_array($host, ['localhost', '127.0.0.1', '0.0.0.0', '::1'], true)
                || str_ends_with($host, '.test') || str_ends_with($host, '.local')
                || (filter_var($host, FILTER_VALIDATE_IP) && ! filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE));

            if ($isLocal) {
                return null;
            }
        }

        return ['text' => $text, 'url' => $url];
    }

    /**
     * @param  array<int, array{text: string, url: string}|null>  $buttons
     * @return array<int, array{text: string, url: string}>
     */
    public static function buttons(array $buttons): array
    {
        return array_values(array_filter($buttons));
    }
}
