<?php

namespace Tests\Feature\Telegram;

use App\Jobs\SendTelegramMessage;
use App\Services\Telegram\TelegramApiException;
use App\Services\Telegram\TelegramNotificationService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class SendTelegramMessageJobTest extends TestCase
{
    private const TOKEN = '987654:SECRET-TOKEN';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'telegram.enabled' => true,
            'telegram.bot_token' => self::TOKEN,
            'cache.default' => 'array',
        ]);
    }

    private function job(): SendTelegramMessage
    {
        return new SendTelegramMessage('-1001', 'booking.created', '<b>Booking</b>', ['inline_keyboard' => [[['text' => 'Xem', 'url' => 'https://checkinnao.com/x']]]]);
    }

    private function handle(SendTelegramMessage $job): void
    {
        app()->call([$job, 'handle']);
    }

    public function test_sends_html_message_with_inline_keyboard(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 1]])]);

        $this->handle($this->job());

        Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/bot'.self::TOKEN.'/sendMessage')
            && $request['chat_id'] === '-1001'
            && $request['parse_mode'] === 'HTML'
            && json_decode($request['reply_markup'], true)['inline_keyboard'][0][0]['url'] === 'https://checkinnao.com/x');
        $this->assertSame('sent', app(TelegramNotificationService::class)->history()[0]['status']);
    }

    public function test_rate_limit_releases_job_with_retry_after(): void
    {
        Http::fake(['*' => Http::response(['ok' => false, 'description' => 'Too Many Requests', 'parameters' => ['retry_after' => 7]], 429)]);
        $job = $this->job();
        $queueJob = \Mockery::mock(\Illuminate\Contracts\Queue\Job::class);
        $queueJob->shouldReceive('release')->once()->with(7);
        $queueJob->shouldReceive('isReleased', 'isDeleted', 'hasFailed')->andReturn(false);
        $job->setJob($queueJob);

        $this->handle($job);
    }

    public function test_temporary_error_is_rethrown_for_retry(): void
    {
        Http::fake(['*' => Http::response(['ok' => false, 'description' => 'Bad Gateway'], 502)]);

        $this->expectException(TelegramApiException::class);
        $this->handle($this->job());
    }

    public function test_timeout_is_retried_and_never_leaks_token(): void
    {
        Http::fake(fn () => throw new ConnectionException('cURL error 28: timeout for https://api.telegram.org/bot'.self::TOKEN.'/sendMessage'));

        try {
            $this->handle($this->job());
            $this->fail('Expected TelegramApiException');
        } catch (TelegramApiException $e) {
            $this->assertStringNotContainsString(self::TOKEN, $e->getMessage());
            $this->assertFalse($e->isPermanent());
        }
    }

    public function test_permanent_error_fails_without_retry_and_is_logged_without_token(): void
    {
        Http::fake(['*' => Http::response(['ok' => false, 'description' => 'Bad Request: chat not found'], 400)]);
        Log::spy();
        $job = $this->job();
        $queueJob = \Mockery::mock(\Illuminate\Contracts\Queue\Job::class);
        $queueJob->shouldReceive('fail')->once();
        $queueJob->shouldReceive('attempts')->andReturn(1);
        $job->setJob($queueJob);

        $this->handle($job);
        $job->failed(new TelegramApiException('Telegram API lỗi: Bad Request: chat not found', 400));

        Log::shouldHaveReceived('error')->withArgs(fn ($message, $context) => str_contains($message, 'chat not found')
            && ! str_contains($message.json_encode($context), self::TOKEN) && $context['chat'] === '•1001');
        $this->assertSame('failed', app(TelegramNotificationService::class)->history()[0]['status']);
    }

    public function test_job_does_nothing_when_disabled_after_queueing(): void
    {
        config(['telegram.enabled' => false]);
        Http::fake();

        $this->handle($this->job());

        Http::assertNothingSent();
    }

    public function test_long_messages_are_truncated_to_telegram_limit(): void
    {
        $message = new \App\Services\Telegram\TelegramMessage('admin', 'x', str_repeat("Dòng nội dung dài\n", 400));

        $this->assertLessThanOrEqual(4096, mb_strlen($message->text()));
        $this->assertStringEndsWith('…', $message->text());
    }

    public function test_local_urls_are_not_turned_into_buttons(): void
    {
        config(['telegram.public_urls_only' => true]);

        $this->assertNull(\App\Services\Telegram\TelegramFormat::button('x', 'http://127.0.0.1:8000/admin'));
        $this->assertNull(\App\Services\Telegram\TelegramFormat::button('x', 'http://booking-room.test/admin'));
        $this->assertNull(\App\Services\Telegram\TelegramFormat::button('x', 'javascript:alert(1)'));
        $this->assertNotNull(\App\Services\Telegram\TelegramFormat::button('x', 'https://checkinnao.com/admin-checkinnao'));
    }
}
