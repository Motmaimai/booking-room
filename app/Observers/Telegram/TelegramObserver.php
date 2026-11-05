<?php

namespace App\Observers\Telegram;

use App\Services\Telegram\ActorResolver;
use App\Services\Telegram\TelegramMessage;
use App\Services\Telegram\TelegramNotificationService;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Nền tảng chung cho các observer gửi Telegram.
 *
 * Thay đổi của model được chụp lại ngay khi sự kiện xảy ra (vì nhiều lần lưu trong một transaction sẽ ghi đè
 * getChanges()), còn việc dựng & gửi tin chỉ chạy sau khi transaction commit — rollback thì callback bị huỷ.
 * Mọi lỗi đều bị chặn để không ảnh hưởng nghiệp vụ.
 */
abstract class TelegramObserver
{
    public function __construct(
        protected readonly TelegramNotificationService $telegram,
        protected readonly ActorResolver $actors,
    ) {}

    /**
     * @param  Closure(): (TelegramMessage|null)  $build
     */
    protected function afterCommit(Closure $build): void
    {
        if (! $this->telegram->isEnabled()) {
            return;
        }

        try {
            DB::afterCommit(function () use ($build) {
                try {
                    if ($message = $build()) {
                        $this->telegram->send($message);
                    }
                } catch (Throwable $e) {
                    Log::warning('Telegram: không dựng được thông báo', ['observer' => static::class, 'error' => $e->getMessage()]);
                }
            });
        } catch (Throwable $e) {
            Log::warning('Telegram: không đăng ký được thông báo', ['observer' => static::class, 'error' => $e->getMessage()]);
        }
    }

    /**
     * Các trường đã đổi trong lần lưu hiện tại: [field => [giá trị cũ, giá trị mới]].
     *
     * @param  array<int, string>  $fields
     * @return array<string, array{0: mixed, 1: mixed}>
     */
    protected function changes(\Illuminate\Database\Eloquent\Model $model, array $fields): array
    {
        $changes = [];
        foreach ($fields as $field) {
            if ($model->wasChanged($field)) {
                $changes[$field] = [$model->getOriginal($field), $model->getAttribute($field)];
            }
        }

        return $changes;
    }
}
