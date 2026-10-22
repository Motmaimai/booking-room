<?php

namespace App\Services\Hotel;

use App\Models\Hotel;
use App\Models\HotelImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Thư viện ảnh của khách sạn. Luôn giữ đúng một ảnh đại diện khi khách sạn còn ảnh.
 */
class HotelImageService
{
    /**
     * @param  array<int, UploadedFile>  $files
     */
    public function upload(Hotel $hotel, array $files): void
    {
        foreach ($files as $file) {
            $count = $hotel->images()->count();

            $hotel->images()->create([
                'image' => $file->store('hotels', 'public'),
                'is_primary' => $count === 0,
                'sort_order' => $count,
            ]);
        }
    }

    public function setPrimary(Hotel $hotel, string $imageId): void
    {
        DB::transaction(function () use ($hotel, $imageId) {
            $image = $hotel->images()->whereKey($imageId)->firstOrFail();

            $hotel->images()->update(['is_primary' => false]);
            $image->update(['is_primary' => true]);
        });
    }

    public function delete(Hotel $hotel, string $imageId): void
    {
        /** @var HotelImage|null $image */
        $image = $hotel->images()->whereKey($imageId)->first();

        if (! $image) {
            return;
        }

        Storage::disk('public')->delete($image->image);
        $image->delete();

        if ($image->is_primary) {
            $hotel->images()->first()?->update(['is_primary' => true]);
        }
    }
}
