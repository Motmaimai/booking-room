<?php

namespace App\Services\Place;

use App\Models\Place;
use App\Models\PlaceImage;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Vòng đời bài check-in địa điểm của người dùng: đăng, sửa, quản lý ảnh, xoá.
 * Phân quyền (chủ bài viết) được kiểm tra ở tầng gọi qua PlacePolicy.
 */
class PlaceService
{
    private const EDITABLE = ['title', 'description', 'address', 'province_id', 'category_id'];

    /**
     * @param  array{title: string, description?: ?string, address: string, province_id: string, category_id: string, lat?: mixed, lng?: mixed}  $data
     * @param  array<int, UploadedFile>  $images  Ảnh đầu tiên được dùng làm ảnh đại diện.
     */
    public function create(User $author, array $data, array $images): Place
    {
        return DB::transaction(function () use ($author, $data, $images) {
            $place = Place::create([
                'user_id' => $author->id,
                ...array_intersect_key($data, array_flip(self::EDITABLE)),
                'is_published' => true,
                'lat' => $data['lat'] ?? null,
                'lng' => $data['lng'] ?? null,
            ]);

            if (filled($data['lat'] ?? null) && filled($data['lng'] ?? null)) {
                // Tọa độ do người dùng tự chọn / GPS — chưa được xác minh
                $place->forceFill(['location_source' => Place::LOCATION_SOURCE_USER])->saveQuietly();
            }

            foreach (array_values($images) as $index => $image) {
                $this->storeImage($place, $image, $index === 0);
            }

            return $place;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, UploadedFile>  $newImages  Ảnh bổ sung (không đổi ảnh đại diện).
     */
    public function update(Place $place, array $data, array $newImages = []): Place
    {
        return DB::transaction(function () use ($place, $data, $newImages) {
            $place->update(array_intersect_key($data, array_flip(self::EDITABLE)));

            foreach ($newImages as $image) {
                $this->storeImage($place, $image, false);
            }

            return $place;
        });
    }

    public function setPrimaryImage(Place $place, string $imageId): void
    {
        DB::transaction(function () use ($place, $imageId) {
            $image = $place->images()->whereKey($imageId)->firstOrFail();

            $place->images()->update(['is_primary' => false]);
            $image->update(['is_primary' => true]);
        });
    }

    public function deleteImage(Place $place, string $imageId): void
    {
        $place->images()->whereKey($imageId)->delete();
    }

    public function delete(Place $place): void
    {
        DB::transaction(function () use ($place) {
            $place->images()->delete();
            $place->delete();
        });
    }

    private function storeImage(Place $place, UploadedFile $file, bool $primary): PlaceImage
    {
        return PlaceImage::create([
            'place_id' => $place->id,
            'image' => $file->store('places', 'public'),
            'is_primary' => $primary,
        ]);
    }
}
