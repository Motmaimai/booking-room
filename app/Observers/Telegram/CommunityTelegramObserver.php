<?php

namespace App\Observers\Telegram;

use App\Models\Itinerary;
use App\Models\Place;
use App\Services\Telegram\ActorResolver;
use App\Services\Telegram\Messages\CommunityMessages;
use App\Services\Telegram\TelegramNotificationService;

/**
 * Check-in (Place) và bài viết lịch trình (Itinerary). Lượt thích / bình luận / lưu được gom theo giờ
 * bởi lệnh telegram:community-digest thay vì báo từng lượt.
 */
class CommunityTelegramObserver extends TelegramObserver
{
    public function __construct(TelegramNotificationService $telegram, ActorResolver $actors, private readonly CommunityMessages $messages)
    {
        parent::__construct($telegram, $actors);
    }

    public function created(Place|Itinerary $model): void
    {
        $this->afterCommit(fn () => $model instanceof Place
            ? $this->messages->newCheckin($model)
            : $this->messages->newItinerary($model));
    }

    public function updated(Place|Itinerary $model): void
    {
        if ($model instanceof Place && $model->wasChanged('is_published')) {
            $actor = $this->actors->describe();
            $this->afterCommit(fn () => $this->messages->placeVisibilityChanged($model, $actor));
        }
    }
}
