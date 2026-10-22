<?php

namespace App\Services\Hotel;

use App\Exceptions\BusinessException;
use App\Models\Amenity;
use App\Models\Hotel;
use Illuminate\Support\Facades\DB;

/**
 * Tiện ích chung của khách sạn (wifi, hồ bơi…) do chủ khách sạn tự tạo.
 */
class HotelAmenityService
{
    /**
     * @throws BusinessException khi khách sạn đã có tiện ích cùng tên.
     */
    public function create(Hotel $hotel, string $name, string $icon): Amenity
    {
        if ($hotel->amenities()->where('name', $name)->exists()) {
            throw new BusinessException(__('17cb1099-e77a-4a36-a4d9-64987dbce7fa'));
        }

        return DB::transaction(function () use ($hotel, $name, $icon) {
            $amenity = Amenity::create(['name' => $name, 'icon' => $icon]);
            $hotel->amenities()->attach($amenity->id);

            return $amenity;
        });
    }

    /**
     * Xoá một tiện ích của khách sạn. Bỏ qua nếu tiện ích không thuộc khách sạn.
     *
     * @return bool true nếu đã xoá.
     */
    public function delete(Hotel $hotel, string $amenityId): bool
    {
        $amenity = $hotel->amenities()->whereKey($amenityId)->first();

        if (! $amenity) {
            return false;
        }

        DB::transaction(function () use ($amenity) {
            $amenity->hotels()->detach();
            $amenity->delete();
        });

        return true;
    }
}
