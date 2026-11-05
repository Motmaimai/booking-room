<?php

namespace App\Observers\Telegram;

use App\Models\User;
use App\Services\Telegram\ActorResolver;
use App\Services\Telegram\Messages\UserMessages;
use App\Services\Telegram\TelegramNotificationService;

class UserTelegramObserver extends TelegramObserver
{
    public function __construct(TelegramNotificationService $telegram, ActorResolver $actors, private readonly UserMessages $messages)
    {
        parent::__construct($telegram, $actors);
    }

    public function created(User $user): void
    {
        // Vai trò được gán sau khi tạo user (cùng transaction đăng ký) → dựng tin sau commit để đọc được vai trò
        $this->afterCommit(fn () => $this->messages->registered($user->fresh() ?? $user));
    }

    public function updated(User $user): void
    {
        if ($user->wasChanged('status')) {
            $actor = $this->actors->describe();
            $this->afterCommit(fn () => $this->messages->statusChanged($user, $actor));
        }
    }
}
