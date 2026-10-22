<?php

namespace App\Services\Hotel;

use App\Models\Hotel;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Hồ sơ khách sạn do chủ khách sạn tự quản lý: thông tin chung, vị trí, giờ nhận / trả phòng.
 */
class HotelProfileService
{
    private const EDITABLE = [
        'name', 'star_rating', 'province_id', 'district', 'address', 'phone',
        'description', 'lat', 'lng', 'checkin_time', 'checkout_time',
    ];

    /**
     * Khách sạn của chủ sở hữu (mỗi chủ hiện quản lý một khách sạn).
     */
    public function forOwner(User $owner): ?Hotel
    {
        return Hotel::where('owner_id', $owner->id)->first();
    }

    /**
     * Cập nhật hồ sơ. Đổi tên sẽ sinh slug mới để đường dẫn khớp với tên.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(Hotel $hotel, array $data): Hotel
    {
        $attributes = array_intersect_key($data, array_flip(self::EDITABLE));

        if (isset($attributes['name']) && $attributes['name'] !== $hotel->name) {
            $attributes['slug'] = Str::slug($attributes['name']).'-'.Str::random(5);
        }

        $hotel->update($attributes);

        return $hotel;
    }
}
