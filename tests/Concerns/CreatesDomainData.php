<?php

namespace Tests\Concerns;

use App\Models\Booking;
use App\Models\Hotel;
use App\Models\Itinerary;
use App\Models\Place;
use App\Models\RoomType;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Tạo nhanh dữ liệu nghiệp vụ tối thiểu cho test (dự án chỉ có UserFactory).
 */
trait CreatesDomainData
{
    protected function userWithRole(string $role, array $attributes = []): User
    {
        \App\Models\Role::findOrCreate($role, 'web');

        return tap(User::factory()->create($attributes))->assignRole($role);
    }

    protected function makePlace(User $owner, array $attributes = []): Place
    {
        return Place::forceCreate([
            'user_id' => $owner->id,
            'title' => 'Hồ Tuyền Lâm sương sớm',
            'slug' => 'place-'.Str::lower(Str::random(8)),
            'address' => 'Đà Lạt',
            'is_published' => true,
            ...$attributes,
        ]);
    }

    protected function makeItinerary(User $owner, array $attributes = []): Itinerary
    {
        return Itinerary::forceCreate([
            'user_id' => $owner->id,
            'title' => 'Đà Lạt 3 ngày 2 đêm',
            'slug' => 'itinerary-'.Str::lower(Str::random(8)),
            'total_days' => 1,
            'is_published' => true,
            ...$attributes,
        ]);
    }

    protected function makeHotel(User $owner, array $attributes = []): Hotel
    {
        return Hotel::forceCreate([
            'owner_id' => $owner->id,
            'name' => 'Dalat Pine Hill',
            'slug' => 'hotel-'.Str::lower(Str::random(8)),
            'is_active' => true,
            ...$attributes,
        ]);
    }

    protected function makeRoomType(Hotel $hotel, array $attributes = []): RoomType
    {
        return RoomType::forceCreate([
            'hotel_id' => $hotel->id,
            'name' => 'Deluxe',
            'base_price' => 1_000_000,
            'quantity' => 5,
            'max_adults' => 2,
            'is_active' => true,
            ...$attributes,
        ]);
    }

    protected function makeBooking(RoomType $roomType, ?User $customer = null, array $attributes = []): Booking
    {
        return Booking::forceCreate([
            'hotel_id' => $roomType->hotel_id,
            'room_type_id' => $roomType->id,
            'user_id' => $customer?->id,
            'booking_code' => 'BK-'.Str::upper(Str::random(8)),
            'customer_name' => $customer?->name ?? 'Khách',
            'customer_phone' => '0900000000',
            'customer_email' => $customer?->email ?? 'khach@example.com',
            'check_in_date' => now()->addDay()->toDateString(),
            'check_out_date' => now()->addDays(3)->toDateString(),
            'adults' => 2,
            'children' => 0,
            'rooms' => 1,
            'total_price' => 2_000_000,
            'status' => Booking::STATUS_PENDING,
            ...$attributes,
        ]);
    }
}
