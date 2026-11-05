<?php

namespace App\Observers\Telegram;

use App\Models\RoomType;
use App\Models\RoomTypePrice;
use App\Services\Telegram\ActorResolver;
use App\Services\Telegram\Messages\HotelMessages;
use App\Services\Telegram\TelegramNotificationService;

/**
 * Giá theo thứ trong tuần. Form quản lý phòng lưu 7 dòng giá mỗi lần → chỉ báo khi giá thực sự khác,
 * và gom thành một tin cho mỗi hạng phòng (dedupe 2 phút).
 */
class RoomTypePriceTelegramObserver extends TelegramObserver
{
    public function __construct(TelegramNotificationService $telegram, ActorResolver $actors, private readonly HotelMessages $messages)
    {
        parent::__construct($telegram, $actors);
    }

    public function created(RoomTypePrice $price): void
    {
        $roomType = RoomType::find($price->room_type_id);

        // Dòng giá mặc định bằng giá cơ bản (tạo kèm hạng phòng mới) không phải là thay đổi giá
        if (! $roomType || (float) $price->price === (float) $roomType->base_price || $roomType->created_at?->gt(now()->subMinutes(2))) {
            return;
        }

        $this->notify($price);
    }

    public function updated(RoomTypePrice $price): void
    {
        if ($price->wasChanged('price') && (float) $price->getOriginal('price') !== (float) $price->price) {
            $this->notify($price);
        }
    }

    private function notify(RoomTypePrice $price): void
    {
        $actor = $this->actors->describe();
        $this->afterCommit(function () use ($price, $actor) {
            $roomType = RoomType::find($price->room_type_id);

            return $roomType ? $this->messages->weeklyPricesUpdated($roomType, $actor) : null;
        });
    }
}
