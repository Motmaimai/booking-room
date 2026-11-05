<?php

namespace App\Observers\Telegram;

use App\Models\Hotel;
use App\Services\Telegram\ActorResolver;
use App\Services\Telegram\Messages\HotelMessages;
use App\Services\Telegram\TelegramNotificationService;

class HotelTelegramObserver extends TelegramObserver
{
    /** Thông tin quan trọng: đổi là báo cho quản trị viên */
    private const IMPORTANT = ['name', 'address', 'district', 'province_id', 'phone', 'email', 'star_rating', 'checkin_time', 'checkout_time'];

    public function __construct(TelegramNotificationService $telegram, ActorResolver $actors, private readonly HotelMessages $messages)
    {
        parent::__construct($telegram, $actors);
    }

    public function created(Hotel $hotel): void
    {
        $this->afterCommit(fn () => $this->messages->registered($hotel));
    }

    public function updated(Hotel $hotel): void
    {
        $actor = $this->actors->describe();

        if ($hotel->wasChanged('is_active')) {
            $this->afterCommit(fn () => $this->messages->activationChanged($hotel, $actor));
        }

        if ($changes = $this->changes($hotel, self::IMPORTANT)) {
            $this->afterCommit(fn () => $this->messages->profileUpdated($hotel, $changes, $actor));
        }
    }
}
