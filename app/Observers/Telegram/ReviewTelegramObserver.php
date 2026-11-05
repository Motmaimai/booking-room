<?php

namespace App\Observers\Telegram;

use App\Models\Review;
use App\Services\Telegram\ActorResolver;
use App\Services\Telegram\Messages\HotelMessages;
use App\Services\Telegram\TelegramNotificationService;

class ReviewTelegramObserver extends TelegramObserver
{
    public function __construct(TelegramNotificationService $telegram, ActorResolver $actors, private readonly HotelMessages $messages)
    {
        parent::__construct($telegram, $actors);
    }

    public function created(Review $review): void
    {
        $this->afterCommit(fn () => $this->messages->reviewCreated($review));
    }
}
