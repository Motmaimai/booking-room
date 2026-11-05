<?php

namespace App\Observers\Telegram;

use App\Models\RoomType;
use App\Services\Telegram\ActorResolver;
use App\Services\Telegram\Messages\HotelMessages;
use App\Services\Telegram\TelegramNotificationService;

class RoomTypeTelegramObserver extends TelegramObserver
{
    /** Thay đổi ảnh hưởng tới giá / tồn phòng / trạng thái kinh doanh */
    private const IMPORTANT = ['name', 'base_price', 'quantity', 'is_active', 'max_adults', 'max_children'];

    public function __construct(TelegramNotificationService $telegram, ActorResolver $actors, private readonly HotelMessages $messages)
    {
        parent::__construct($telegram, $actors);
    }

    public function created(RoomType $roomType): void
    {
        $actor = $this->actors->describe();
        $this->afterCommit(fn () => $this->messages->roomTypeCreated($roomType, $actor));
    }

    public function updated(RoomType $roomType): void
    {
        if ($changes = $this->changes($roomType, self::IMPORTANT)) {
            $actor = $this->actors->describe();
            $this->afterCommit(fn () => $this->messages->roomTypeUpdated($roomType, $changes, $actor));
        }
    }
}
