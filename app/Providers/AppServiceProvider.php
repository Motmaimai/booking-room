<?php

namespace App\Providers;

use App\Jobs\SendTelegramMessage;
use App\Listeners\UpdateUserDeviceInfoOnLogin;
use App\Models\Booking;
use App\Models\Hotel;
use App\Models\Itinerary;
use App\Models\Notification;
use App\Models\Place;
use App\Models\PlaceImage;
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
use App\Services\Map\Geocoding\Geocoder;
use App\Services\Map\Geocoding\NominatimGeocoder;
use App\Services\Map\MapCache;
use App\Services\Telegram\Messages\SystemMessages;
use App\Services\Telegram\TelegramNotificationService;
use Illuminate\Auth\Events\Login;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Nhà cung cấp geocoding (config/maps.php → geocoding.driver)
        $this->app->bind(Geocoder::class, fn ($app) => match (config('maps.geocoding.driver')) {
            default => $app->make(NominatimGeocoder::class),
        });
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
        $this->registerMapDiscovery();
    }

    /**
     * Bản đồ khám phá: giới hạn tần suất API công khai, làm mới cache marker khi địa điểm thay đổi.
     */
    private function registerMapDiscovery(): void
    {
        RateLimiter::for('map', fn (Request $request) => Limit::perMinute(120)->by($request->ip()));

        foreach ([Place::class, PlaceImage::class] as $model) {
            $model::saved(fn () => MapCache::bump());
            $model::deleted(fn () => MapCache::bump());
        }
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
