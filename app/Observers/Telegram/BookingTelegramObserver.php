<?php

namespace App\Observers\Telegram;

use App\Models\Booking;
use App\Services\Telegram\ActorResolver;
use App\Services\Telegram\Messages\BookingMessages;
use App\Services\Telegram\Messages\FinanceMessages;
use App\Services\Telegram\TelegramNotificationService;

class BookingTelegramObserver extends TelegramObserver
{
    public function __construct(
        TelegramNotificationService $telegram,
        ActorResolver $actors,
        private readonly BookingMessages $messages,
        private readonly FinanceMessages $finance,
    ) {
        parent::__construct($telegram, $actors);
    }

    public function created(Booking $booking): void
    {
        $this->afterCommit(fn () => $this->messages->created($booking));
    }

    public function updated(Booking $booking): void
    {
        if ($booking->wasChanged('status')) {
            $previous = $booking->getOriginal('status');
            $role = $this->actors->forBooking($booking);
            $actor = $this->actors->describe($role);

            $this->afterCommit(fn () => match ($booking->status) {
                Booking::STATUS_CONFIRMED => $this->messages->confirmed($booking, $actor),
                Booking::STATUS_CANCELLED => $this->messages->cancelled($booking, $role, $actor, $previous),
                Booking::STATUS_CHECKED_IN => $this->messages->checkedIn($booking, $actor),
                Booking::STATUS_CHECKED_OUT => $this->messages->checkedOut($booking, $actor),
                default => null,
            });
        }

        if ($booking->wasChanged('escrow_released_at') && $booking->escrow_released_at) {
            $this->afterCommit(fn () => $this->finance->escrowReleased($booking));
        }
    }
}
