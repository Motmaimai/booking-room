<?php

namespace App\Services\Hotel;

use App\Models\Amenity;
use App\Models\Hotel;
use App\Models\RoomType;
use App\Models\RoomTypeImage;
use App\Services\Media\ImageUploadService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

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

    public function __construct(private ImageUploadService $uploads) {}

    /**
     * Lưu toàn bộ danh sách hạng phòng từ form quản lý.
     *
     * @param  array<int, array<string, mixed>>  $roomTypes  Mỗi phần tử có thể có `id` (đã lưu), `amenities` [{id}], `prices` [thứ => giá].
     * @param  array<int, array<int, UploadedFile>>  $newImages  Ảnh mới theo cùng chỉ số với $roomTypes.
     */
    public function saveAll(Hotel $hotel, array $roomTypes, array $newImages = []): void
    {
        $uploads = [];
        foreach (array_keys($roomTypes) as $index) {
            foreach ($newImages[$index] ?? [] as $imageIndex => $file) {
                $uploads["$index.$imageIndex"] = [$file, 'room', "newImages.$index.$imageIndex"];
            }
        }

        $this->uploads->persist($uploads, fn (array $paths) => DB::transaction(function () use ($hotel, $roomTypes, $paths) {
            Hotel::whereKey($hotel->getKey())->lockForUpdate()->firstOrFail();
            $roomPaths = [];
            foreach ($paths as $key => $path) {
                [$index] = explode('.', $key, 2);
                $roomPaths[$index][] = $path;
            }
            foreach ($roomTypes as $index => $data) {
                $attributes = array_intersect_key($data, array_flip(self::EDITABLE));

                if (! empty($data['id'])) {
                    $roomType = $hotel->roomTypes()->findOrFail($data['id']);
                    $roomType->update($attributes);
                } else {
                    $roomType = $hotel->roomTypes()->create($attributes);
                }

                $this->syncAmenities($roomType, $data['amenities'] ?? []);
                $sort = $roomType->images()->count();
                foreach ($roomPaths[$index] ?? [] as $path) {
                    $roomType->images()->create(['image' => $path, 'sort_order' => $sort++]);
                }
                $this->syncWeeklyPrices($roomType, $data['prices'] ?? []);
            }
        }));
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

        $image->delete();
        $this->uploads->removeUnreferenced($image->image, 'room-types');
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
