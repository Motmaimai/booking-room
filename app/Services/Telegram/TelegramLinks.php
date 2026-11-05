<?php

namespace App\Services\Telegram;

use App\Filament\Pages\AdminDashboard;
use App\Filament\Resources\Bookings\BookingResource;
use App\Filament\Resources\Hotels\HotelResource;
use App\Filament\Resources\Itineraries\ItineraryResource;
use App\Filament\Resources\Places\PlaceResource;
use App\Filament\Resources\RoomTypes\RoomTypeResource;
use App\Filament\Resources\Transactions\TransactionResource;
use App\Filament\Resources\Users\UserResource;
use Throwable;

/**
 * Link thật tới trang quản trị (Filament, đã có phân quyền riêng) và trang công khai.
 * Không chứa token hay thông tin xác thực; người bấm vẫn phải đăng nhập và có quyền.
 */
final class TelegramLinks
{
    private const RESOURCES = [
        'booking' => BookingResource::class,
        'hotel' => HotelResource::class,
        'itinerary' => ItineraryResource::class,
        'place' => PlaceResource::class,
        'room_type' => RoomTypeResource::class,
        'transaction' => TransactionResource::class,
        'user' => UserResource::class,
    ];

    public static function admin(string $resource, ?string $recordId = null): ?string
    {
        try {
            $class = self::RESOURCES[$resource];

            return $recordId
                ? $class::getUrl('view', ['record' => $recordId], panel: 'admin')
                : $class::getUrl('index', panel: 'admin');
        } catch (Throwable) {
            return null;
        }
    }

    public static function adminIndex(string $resource, array $filters = []): ?string
    {
        try {
            return self::RESOURCES[$resource]::getUrl('index', $filters ? ['filters' => $filters] : [], panel: 'admin');
        } catch (Throwable) {
            return null;
        }
    }

    public static function dashboard(): ?string
    {
        try {
            return AdminDashboard::getUrl(panel: 'admin');
        } catch (Throwable) {
            return null;
        }
    }

    public static function route(string $name, mixed $parameters = []): ?string
    {
        try {
            return route($name, $parameters);
        } catch (Throwable) {
            return null;
        }
    }
}
