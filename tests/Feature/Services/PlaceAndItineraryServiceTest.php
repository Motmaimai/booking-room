<?php

namespace Tests\Feature\Services;

use App\Models\Itinerary;
use App\Models\ItineraryDay;
use App\Models\PlaceImage;
use App\Models\User;
use App\Services\Itinerary\ItineraryService;
use App\Services\Place\PlaceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesDomainData;
use Tests\TestCase;

class PlaceAndItineraryServiceTest extends TestCase
{
    use CreatesDomainData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    public function test_create_place_publishes_it_and_marks_first_image_primary(): void
    {
        $author = User::factory()->create();

        $place = app(PlaceService::class)->create($author, [
            'title' => 'Đồi chè Cầu Đất',
            'address' => 'Lâm Đồng',
            'province_id' => null,
            'category_id' => null,
            'user_id' => 'ignored',
        ], [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')]);

        $this->assertTrue($place->is_published);
        $this->assertSame($author->id, $place->user_id);
        $this->assertSame([true, false], $place->images()->orderBy('created_at')->pluck('is_primary')->map(fn ($v) => (bool) $v)->all());
        Storage::disk('public')->assertExists($place->images->first()->image);
    }

    public function test_set_primary_image_only_accepts_images_of_the_place(): void
    {
        $owner = User::factory()->create();
        $place = $this->makePlace($owner);
        $other = $this->makePlace($owner);
        $foreign = PlaceImage::create(['place_id' => $other->id, 'image' => 'x.jpg', 'is_primary' => false]);

        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        app(PlaceService::class)->setPrimaryImage($place, $foreign->id);
    }

    public function test_policy_blocks_editing_someone_elses_place(): void
    {
        [$owner, $stranger] = User::factory()->count(2)->create();
        $place = $this->makePlace($owner);

        $this->assertTrue($owner->can('update', $place));
        $this->assertFalse($stranger->can('update', $place));
    }

    public function test_itinerary_update_syncs_days_and_total(): void
    {
        $author = User::factory()->create();
        $service = app(ItineraryService::class);
        $itinerary = $service->create($author, ['title' => 'Hà Giang mùa lúa'], [
            ['day_number' => 1, 'title' => 'Ngày 1', 'activities' => []],
            ['day_number' => 2, 'title' => 'Ngày 2', 'activities' => []],
        ]);
        $this->assertSame(2, $itinerary->total_days);
        [$first] = $itinerary->days()->get()->all();

        $service->update($itinerary, ['title' => 'Hà Giang 3 ngày'], [
            ['id' => $first->id, 'title' => 'Ngày đầu', 'activities' => []],
            ['title' => 'Ngày mới', 'activities' => []],
            ['title' => 'Ngày cuối', 'activities' => []],
        ]);

        $itinerary->refresh();
        $this->assertSame('Hà Giang 3 ngày', $itinerary->title);
        $this->assertSame(3, $itinerary->total_days);
        $this->assertSame(['Ngày đầu', 'Ngày mới', 'Ngày cuối'], $itinerary->days()->pluck('title')->all());
        $this->assertSame([1, 2, 3], $itinerary->days()->pluck('day_number')->all());
    }

    public function test_delete_itinerary_removes_days(): void
    {
        $author = User::factory()->create();
        $service = app(ItineraryService::class);
        $itinerary = $service->create($author, ['title' => 'Sapa'], [['title' => 'Ngày 1']]);

        $service->delete($itinerary);

        $this->assertSame(0, Itinerary::count());
        $this->assertSame(0, ItineraryDay::count());
    }

    public function test_removing_a_checkin_image_keeps_a_file_referenced_by_an_itinerary(): void
    {
        $author = User::factory()->create();
        $place = $this->makePlace($author);
        $places = app(PlaceService::class);
        $places->update($place, [], [UploadedFile::fake()->image('shared.jpg')]);
        $image = $place->images()->sole();
        app(ItineraryService::class)->create($author, ['title' => 'Shared photos'], [[
            'title' => 'First day',
            'activities' => [['thumbnail' => [$image->image]]],
        ]]);

        $places->deleteImage($place, $image->id);

        $this->assertModelMissing($image);
        Storage::disk('public')->assertExists($image->image);
    }
}
