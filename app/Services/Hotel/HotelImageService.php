<?php

namespace App\Services\Hotel;

use App\Models\Hotel;
use App\Services\Media\ImageUploadService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Thư viện ảnh của khách sạn. Luôn giữ đúng một ảnh đại diện khi khách sạn còn ảnh.
 */
class HotelImageService
{
    public function __construct(private ImageUploadService $uploads) {}

    /**
     * @param  array<int, UploadedFile>  $files
     */
    public function upload(Hotel $hotel, array $files): void
    {
        $uploads = [];
        foreach ($files as $index => $file) {
            $uploads[] = [$file, 'hotel', "newImages.$index"];
        }

        $this->uploads->persist($uploads, fn (array $paths) => DB::transaction(function () use ($hotel, $paths) {
            Hotel::whereKey($hotel->getKey())->lockForUpdate()->firstOrFail();
            $last = $hotel->images()->max('sort_order');
            $sort = $last === null ? 0 : $last + 1;
            foreach ($paths as $path) {
                $hotel->images()->create([
                    'image' => $path,
                    'is_primary' => $sort === 0,
                    'sort_order' => $sort++,
                ]);
            }
        }));
    }

    public function setPrimary(Hotel $hotel, string $imageId): void
    {
        DB::transaction(function () use ($hotel, $imageId) {
            Hotel::whereKey($hotel->getKey())->lockForUpdate()->firstOrFail();
            $image = $hotel->images()->whereKey($imageId)->firstOrFail();

            $hotel->images()->update(['is_primary' => false]);
            $image->update(['is_primary' => true]);
        });
    }

    public function delete(Hotel $hotel, string $imageId): void
    {
        $path = DB::transaction(function () use ($hotel, $imageId) {
            Hotel::whereKey($hotel->getKey())->lockForUpdate()->firstOrFail();
            $image = $hotel->images()->whereKey($imageId)->first();
            if (! $image) {
                return null;
            }
            $image->delete();
            if ($image->is_primary) {
                $hotel->images()->first()?->update(['is_primary' => true]);
            }

            return $image->image;
        });
        if ($path !== null) {
            $this->uploads->removeUnreferenced($path, 'hotels');
        }
    }
}
