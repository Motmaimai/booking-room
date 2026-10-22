<?php

namespace App\Services\Itinerary;

use App\Models\Itinerary;
use App\Models\ItineraryDay;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Vòng đời lịch trình du lịch: tạo, sửa (kèm danh sách ngày & hoạt động), xoá, lưu ảnh hoạt động.
 * Phân quyền (người tạo) được kiểm tra ở tầng gọi qua ItineraryPolicy.
 */
class ItineraryService
{
    /**
     * @param  array{title: string, description?: ?string}  $data
     * @param  array<int, array{day_number?: int, title: string, activities?: array}>  $days
     */
    public function create(User $author, array $data, array $days, ?UploadedFile $thumbnail = null): Itinerary
    {
        return DB::transaction(function () use ($author, $data, $days, $thumbnail) {
            $itinerary = Itinerary::create([
                'user_id' => $author->id,
                'title' => $data['title'],
                'slug' => Str::slug($data['title']).'-'.Str::random(5),
                'total_days' => count($days),
                'description' => $data['description'] ?? null,
                'thumbnail' => $thumbnail?->store('itineraries', 'public'),
            ]);

            foreach (array_values($days) as $index => $day) {
                ItineraryDay::create([
                    'itinerary_id' => $itinerary->id,
                    'day_number' => $day['day_number'] ?? $index + 1,
                    'title' => $day['title'],
                    'activities' => $day['activities'] ?? [],
                ]);
            }

            return $itinerary;
        });
    }

    /**
     * Đồng bộ lịch trình với dữ liệu form: ngày bị bỏ sẽ bị xoá, ngày mới được tạo, số ngày được đánh lại từ 1.
     *
     * @param  array{title: string, description?: ?string}  $data
     * @param  array<int, array{id?: ?string, title: string, activities?: array}>  $days
     */
    public function update(Itinerary $itinerary, array $data, array $days, ?UploadedFile $thumbnail = null): Itinerary
    {
        return DB::transaction(function () use ($itinerary, $data, $days, $thumbnail) {
            $attributes = [
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'total_days' => count($days),
            ];

            if ($thumbnail) {
                $attributes['thumbnail'] = $thumbnail->store('itineraries', 'public');
            }

            $itinerary->update($attributes);

            $keptIds = collect($days)->pluck('id')->filter()->all();
            $itinerary->days()->whereNotIn('id', $keptIds)->delete();

            foreach (array_values($days) as $index => $day) {
                $itinerary->days()->updateOrCreate(
                    ['id' => $day['id'] ?? null],
                    [
                        'title' => $day['title'],
                        'activities' => $day['activities'] ?? [],
                        'day_number' => $index + 1,
                    ],
                );
            }

            return $itinerary;
        });
    }

    public function delete(Itinerary $itinerary): void
    {
        DB::transaction(function () use ($itinerary) {
            $itinerary->days()->delete();
            $itinerary->delete();
        });
    }

    /**
     * Lưu ảnh minh hoạ cho một hoạt động; giữ nguyên các phần tử đã là đường dẫn.
     *
     * @param  array<int, UploadedFile|string>  $files
     * @return array<int, string>
     */
    public function storeActivityImages(array $files): array
    {
        return array_map(
            fn ($file) => $file instanceof UploadedFile ? $file->store('itineraries', 'public') : $file,
            array_values($files),
        );
    }
}
