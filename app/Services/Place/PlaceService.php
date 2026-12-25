<?php

namespace App\Services\Place;

use App\Models\Place;
use App\Models\User;
use App\Services\Media\ImageUploadService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Vòng đời bài check-in địa điểm của người dùng: đăng, sửa, quản lý ảnh, xoá.
 * Phân quyền (chủ bài viết) được kiểm tra ở tầng gọi qua PlacePolicy.
 */
class PlaceService
{
    private const EDITABLE = ['title', 'description', 'address', 'province_id', 'category_id'];

    public const MAX_IMAGES = 5;

    public function __construct(private ImageUploadService $uploads) {}

    /**
     * @param  array{title: string, description?: ?string, address: string, province_id: string, category_id: string, lat?: mixed, lng?: mixed}  $data
     * @param  array<int, UploadedFile>  $images  Ảnh đầu tiên được dùng làm ảnh đại diện.
     */
    public function create(User $author, array $data, array $images): Place
    {
        if (count($images) < 1) {
            throw ValidationException::withMessages(['images' => __('Choose at least one image.')]);
        }
        $uploads = $this->checkinUploads($images, 'images');

        return $this->uploads->persist($uploads, fn (array $paths) => DB::transaction(function () use ($author, $data, $paths) {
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

            foreach ($paths as $index => $path) {
                $place->images()->create(['image' => $path, 'is_primary' => $index === 0]);
            }

            return $place;
        }));
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, UploadedFile>  $newImages  Ảnh bổ sung (không đổi ảnh đại diện).
     */
    public function update(Place $place, array $data, array $newImages = []): Place
    {
        $uploads = $this->checkinUploads($newImages, 'newImages');

        return $this->uploads->persist($uploads, fn (array $paths) => DB::transaction(function () use ($place, $data, $paths) {
            Place::whereKey($place->getKey())->lockForUpdate()->firstOrFail();
            if ($paths && $place->images()->count() + count($paths) > self::MAX_IMAGES) {
                throw ValidationException::withMessages(['newImages' => __('A check-in can have at most :count images.', ['count' => self::MAX_IMAGES])]);
            }

            $place->update(array_intersect_key($data, array_flip(self::EDITABLE)));

            foreach ($paths as $path) {
                $place->images()->create(['image' => $path, 'is_primary' => false]);
            }

            return $place;
        }));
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
        $path = DB::transaction(function () use ($place, $imageId) {
            Place::whereKey($place->getKey())->lockForUpdate()->firstOrFail();
            $image = $place->images()->whereKey($imageId)->first();
            $image?->delete();

            return $image?->image;
        });

        $this->removeManagedImages(array_filter([$path]));
    }

    public function delete(Place $place): void
    {
        $paths = DB::transaction(function () use ($place) {
            Place::whereKey($place->getKey())->lockForUpdate()->firstOrFail();
            $paths = $place->images()->pluck('image')->all();
            $place->images()->delete();
            $place->delete();

            return $paths;
        });
        $this->removeManagedImages($paths);
    }

    private function removeManagedImages(array $paths): void
    {
        foreach (array_unique($paths) as $path) {
            if (preg_match('~^places/(?:v1v?|v2-\d+x\d+)-[a-f0-9-]{36}\.[a-z]+$~D', $path)) {
                $this->uploads->removeUnreferenced($path, 'places');
            }
        }
    }

    private function checkinUploads(array $files, string $field): array
    {
        if (count($files) > self::MAX_IMAGES) {
            throw ValidationException::withMessages([$field => __('A check-in can have at most :count images.', ['count' => self::MAX_IMAGES])]);
        }

        $uploads = [];
        foreach ($files as $index => $file) {
            $uploads[] = [$file, 'checkin', "$field.$index"];
        }

        return $uploads;
    }
}
