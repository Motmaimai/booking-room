<?php

namespace App\Providers;

use App\Jobs\SendTelegramMessage;
use App\Listeners\UpdateUserDeviceInfoOnLogin;
use App\Models\Booking;
use App\Models\Hotel;
use App\Models\Itinerary;
use App\Models\Notification;
use App\Models\Place;
use App\Models\Review;
use App\Models\RoomType;
use App\Models\RoomTypePrice;
use App\Models\Transaction;
use App\Models\User;
use App\Observers\NotificationObserver;
use App\Observers\Telegram\BookingTelegramObserver;
use App\Observers\Telegram\CommunityTelegramObserver;
use App\Observers\Telegram\HotelTelegramObserver;
use App\Observers\Telegram\ReviewTelegramObserver;
use App\Observers\Telegram\RoomTypePriceTelegramObserver;
use App\Observers\Telegram\RoomTypeTelegramObserver;
use App\Observers\Telegram\TransactionTelegramObserver;
use App\Observers\Telegram\UserTelegramObserver;
use App\Services\Telegram\Messages\SystemMessages;
use App\Services\Telegram\TelegramNotificationService;
use Illuminate\Auth\Events\Login;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Schema::defaultStringLength(191);
        Gate::before(function ($user, $ability) {
            return $user->hasRole('super_admin') ? true : null;
        });
        Event::listen(Login::class, UpdateUserDeviceInfoOnLogin::class);
        Notification::observe(NotificationObserver::class);

        $this->registerTelegramNotifications();
    }

    /**
     * Thông báo giám sát qua Telegram (xem TELEGRAM_NOTIFICATION.md).
     */
    private function registerTelegramNotifications(): void
    {
        User::observe(UserTelegramObserver::class);
        Place::observe(CommunityTelegramObserver::class);
        Itinerary::observe(CommunityTelegramObserver::class);
        Hotel::observe(HotelTelegramObserver::class);
        RoomType::observe(RoomTypeTelegramObserver::class);
        RoomTypePrice::observe(RoomTypePriceTelegramObserver::class);
        Review::observe(ReviewTelegramObserver::class);
        Booking::observe(BookingTelegramObserver::class);
        Transaction::observe(TransactionTelegramObserver::class);

        // Cảnh báo job thất bại (trừ chính job gửi Telegram để tránh vòng lặp)
        Queue::failing(function (JobFailed $event) {
            if ($event->job->resolveName() === SendTelegramMessage::class) {
                return;
            }

            try {
                app(TelegramNotificationService::class)->send(
                    app(SystemMessages::class)->queueJobFailed($event->job->resolveName(), $event->job->getQueue(), $event->exception)
                );
            } catch (\Throwable) {
                // Không để cảnh báo làm hỏng worker
            }
        });
    }
}
