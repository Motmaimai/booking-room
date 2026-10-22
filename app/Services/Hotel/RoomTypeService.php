<?php

namespace App\Services\Hotel;

use App\Models\Amenity;
use App\Models\Hotel;
use App\Models\RoomType;
use App\Models\RoomTypeImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Hạng phòng của khách sạn: thông tin, giá theo thứ trong tuần, tiện ích, ảnh.
 * Mọi thao tác đều giới hạn trong các hạng phòng của khách sạn được truyền vào.
 */
class RoomTypeService
{
    private const EDITABLE = [
        'name', 'description', 'max_adults', 'max_children', 'bedrooms', 'beds',
        'bathrooms', 'base_price', 'quantity', 'room_size', 'is_active',
    ];

    /**
     * Lưu toàn bộ danh sách hạng phòng từ form quản lý.
     *
     * @param  array<int, array<string, mixed>>  $roomTypes  Mỗi phần tử có thể có `id` (đã lưu), `amenities` [{id}], `prices` [thứ => giá].
     * @param  array<int, array<int, UploadedFile>>  $newImages  Ảnh mới theo cùng chỉ số với $roomTypes.
     */
    public function saveAll(Hotel $hotel, array $roomTypes, array $newImages = []): void
    {
        DB::transaction(function () use ($hotel, $roomTypes, $newImages) {
            foreach ($roomTypes as $index => $data) {
                $attributes = array_intersect_key($data, array_flip(self::EDITABLE));

                if (! empty($data['id'])) {
                    $roomType = $hotel->roomTypes()->findOrFail($data['id']);
                    $roomType->update($attributes);
                } else {
                    $roomType = $hotel->roomTypes()->create($attributes);
                }

                $this->syncAmenities($roomType, $data['amenities'] ?? []);
                $this->storeImages($roomType, $newImages[$index] ?? []);
                $this->syncWeeklyPrices($roomType, $data['prices'] ?? []);
            }
        });
    }

    public function setPrimaryImage(Hotel $hotel, string $roomTypeId, string $imageId): void
    {
        DB::transaction(function () use ($hotel, $roomTypeId, $imageId) {
            $roomType = $hotel->roomTypes()->findOrFail($roomTypeId);
            $image = $roomType->images()->whereKey($imageId)->firstOrFail();

            $roomType->images()->update(['is_primary' => false]);
            $image->update(['is_primary' => true]);
        });
    }

    public function deleteImage(Hotel $hotel, string $imageId): void
    {
        $image = RoomTypeImage::whereKey($imageId)
            ->whereIn('room_type_id', $hotel->roomTypes()->select('id'))
            ->first();

        if (! $image) {
            return;
        }

        Storage::disk('public')->delete($image->image);
        $image->delete();
    }

    /**
     * Tiện ích riêng cho hạng phòng (được gắn vào hạng phòng khi lưu form).
     */
    public function createAmenity(string $name, string $icon): Amenity
    {
        return Amenity::create(['name' => $name, 'icon' => $icon]);
    }

    /**
     * @param  array<int, array{id: string}>  $amenities
     */
    private function syncAmenities(RoomType $roomType, array $amenities): void
    {
        $ids = collect($amenities)->pluck('id')->filter()->all();

        $roomType->amenities()->sync(Amenity::whereKey($ids)->pluck('id')->all());
    }

    /**
     * @param  array<int, UploadedFile>  $files
     */
    private function storeImages(RoomType $roomType, array $files): void
    {
        foreach ($files as $file) {
            $roomType->images()->create([
                'image' => $file->store('room-types', 'public'),
                'sort_order' => $roomType->images()->count(),
            ]);
        }
    }

    /**
     * @param  array<int|string, mixed>  $prices  Khoá là thứ trong tuần (0 = Chủ nhật … 6 = Thứ bảy).
     */
    private function syncWeeklyPrices(RoomType $roomType, array $prices): void
    {
        foreach ($prices as $day => $price) {
            if ((int) $day < 0 || (int) $day > 6) {
                continue;
            }

            $roomType->prices()->updateOrCreate(['day_of_week' => (int) $day], ['price' => $price]);
        }
    }
}
