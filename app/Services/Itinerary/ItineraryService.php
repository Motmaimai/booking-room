<?php

namespace App\Services\Itinerary;

use App\Models\Itinerary;
use App\Models\ItineraryDay;
use App\Models\User;
use App\Services\Media\ImageUploadService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Vòng đời lịch trình du lịch: tạo, sửa (kèm danh sách ngày & hoạt động), xoá, lưu ảnh hoạt động.
 * Phân quyền (người tạo) được kiểm tra ở tầng gọi qua ItineraryPolicy.
 */
class ItineraryService
{
    public function __construct(private ImageUploadService $uploads) {}

    /**
     * @param  array{title: string, description?: ?string}  $data
     * @param  array<int, array{day_number?: int, title: string, activities?: array}>  $days
     */
    public function create(User $author, array $data, array $days, ?UploadedFile $thumbnail = null): Itinerary
    {
        $uploads = $this->pendingUploads($days, $thumbnail, 'thumbnail');

        return $this->uploads->persist($uploads, fn (array $paths) => DB::transaction(function () use ($author, $data, $days, $paths) {
            $itinerary = Itinerary::create([
                'user_id' => $author->id,
                'title' => $data['title'],
                'slug' => Str::slug($data['title']).'-'.Str::random(5),
                'total_days' => count($days),
                'description' => $data['description'] ?? null,
                'thumbnail' => $paths['cover'] ?? null,
            ]);

            foreach (array_values($this->attachActivityImages($days, $paths)) as $index => $day) {
                ItineraryDay::create([
                    'itinerary_id' => $itinerary->id,
                    'day_number' => $day['day_number'] ?? $index + 1,
                    'title' => $day['title'],
                    'activities' => $day['activities'] ?? [],
                ]);
            }

            return $itinerary;
        }));
    }

    /**
     * Đồng bộ lịch trình với dữ liệu form: ngày bị bỏ sẽ bị xoá, ngày mới được tạo, số ngày được đánh lại từ 1.
     *
     * @param  array{title: string, description?: ?string}  $data
     * @param  array<int, array{id?: ?string, title: string, activities?: array}>  $days
     */
    public function update(Itinerary $itinerary, array $data, array $days, ?UploadedFile $thumbnail = null): Itinerary
    {
        $uploads = $this->pendingUploads($days, $thumbnail, 'tempThumbnail');

        return $this->uploads->persist($uploads, fn (array $paths) => DB::transaction(function () use ($itinerary, $data, $days, $paths) {
            $attributes = [
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'total_days' => count($days),
            ];

            if (isset($paths['cover'])) {
                $attributes['thumbnail'] = $paths['cover'];
            }

            $itinerary->update($attributes);

            $keptIds = collect($days)->pluck('id')->filter()->all();
            $itinerary->days()->whereNotIn('id', $keptIds)->delete();

            foreach (array_values($this->attachActivityImages($days, $paths)) as $index => $day) {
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
        }));
    }

    public function delete(Itinerary $itinerary): void
    {
        DB::transaction(function () use ($itinerary) {
            $itinerary->days()->delete();
            $itinerary->delete();
        });
    }

    private function pendingUploads(array $days, ?UploadedFile $thumbnail, string $field): array
    {
        $uploads = $thumbnail ? ['cover' => [$thumbnail, 'itinerary_cover', $field]] : [];
        foreach ($days as $dayIndex => $day) {
            foreach ($day['activities'] ?? [] as $activityIndex => $activity) {
                foreach ((array) ($activity['thumbnail_upload'] ?? []) as $index => $file) {
                    $key = "$dayIndex.$activityIndex.$index";
                    $uploads[$key] = [$file, 'itinerary_activity', "days.$dayIndex.activities.$activityIndex.thumbnail_upload.$index"];
                }
            }
        }

        return $uploads;
    }

    private function attachActivityImages(array $days, array $paths): array
    {
        foreach ($days as $dayIndex => &$day) {
            foreach (array_keys($day['activities'] ?? []) as $activityIndex) {
                $activity = &$day['activities'][$activityIndex];
                if (array_key_exists('thumbnail_upload', $activity)) {
                    $uploaded = [];
                    foreach ((array) $activity['thumbnail_upload'] as $index => $file) {
                        $uploaded[] = $paths["$dayIndex.$activityIndex.$index"];
                    }
                    if ($uploaded) {
                        $activity['thumbnail'] = $uploaded;
                    }
                    unset($activity['thumbnail_upload']);
                }
                unset($activity);
            }
        }
        unset($day);

        return $days;
    }
}
