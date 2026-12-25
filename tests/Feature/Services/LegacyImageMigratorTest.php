<?php

namespace Tests\Feature\Services;

use App\Models\ItineraryDay;
use App\Models\PlaceImage;
use App\Models\User;
use App\Services\Media\ImageUploadService;
use App\Services\Media\LegacyImageMigrator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesDomainData;
use Tests\TestCase;

class LegacyImageMigratorTest extends TestCase
{
    use CreatesDomainData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('local');
    }

    public function test_preview_changes_nothing(): void
    {
        $image = $this->legacyPlaceImage('places/old.jpg');

        $this->artisan('images:migrate')->expectsOutputToContain('Preview only')->assertSuccessful();

        $this->assertSame('places/old.jpg', $image->fresh()->image);
        $this->assertSame(['places/old.jpg'], Storage::disk('public')->allFiles());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_write_converts_references_keeps_originals_and_rolls_back(): void
    {
        $image = $this->legacyPlaceImage('places/old.jpg');
        // Larger than today's upload limit for the profile, it was accepted when it was uploaded.
        config(['image.profiles.checkin.kib' => 1]);
        $user = User::factory()->create(['avatar' => 'avatars/me.jpg']);
        $this->putImage('avatars/me.jpg', 900, 900);
        $original = Storage::disk('public')->get('places/old.jpg');

        $this->artisan('images:migrate --write')->assertSuccessful();

        $new = $image->fresh()->image;
        $this->assertSame([1920, 1280], ImageUploadService::dimensions($new));
        foreach ([$new, ...array_map(fn ($width) => ImageUploadService::variantPath($new, $width), [320, 768, 1280])] as $path) {
            Storage::disk('public')->assertExists($path);
        }
        $this->assertSame([512, 512], ImageUploadService::dimensions($user->fresh()->avatar));
        $this->assertSame($original, Storage::disk('public')->get('places/old.jpg'));

        // A second run has nothing left to do.
        $files = Storage::disk('public')->allFiles();
        $this->artisan('images:migrate --write')->assertSuccessful();
        $this->assertSame($files, Storage::disk('public')->allFiles());

        $manifests = Storage::disk('local')->allFiles('image-migrations');
        $this->assertCount(1, $manifests);
        $this->artisan('images:migrate', ['--rollback' => basename($manifests[0], '.jsonl')])->assertSuccessful();
        $this->assertSame('places/old.jpg', $image->fresh()->image);
        $this->assertSame('avatars/me.jpg', $user->fresh()->avatar);
        $this->assertEqualsCanonicalizing(['places/old.jpg', 'avatars/me.jpg'], Storage::disk('public')->allFiles());
    }

    public function test_activity_json_changes_only_the_image_paths(): void
    {
        $itinerary = $this->makeItinerary(User::factory()->create());
        $day = ItineraryDay::create(['itinerary_id' => $itinerary->id, 'day_number' => 1, 'title' => 'Ngày 1', 'activities' => []]);
        $json = '[{"time":"8","content":"Đi thuê xe","thumbnail":["itineraries/a.jpg","itineraries/gone.jpg"],"thumbnail_upload":{}},'
            .'{"time":"9","thumbnail":"itineraries/a.jpg"},{"time":"10","thumbnail":""},{"time":"11","thumbnail":{"1":"itineraries/a.jpg"}}]';
        DB::table('itinerary_days')->where('id', $day->id)->update(['activities' => $json]);
        $this->putImage('itineraries/a.jpg', 1000, 500);

        $this->artisan('images:migrate --write --profile=itinerary_activity')
            ->expectsOutputToContain('itineraries/gone.jpg: file missing')->assertSuccessful();

        $stored = DB::table('itinerary_days')->where('id', $day->id)->value('activities');
        $new = json_decode($stored)[1]->thumbnail;
        $this->assertSame([1000, 500], ImageUploadService::dimensions($new));
        $this->assertEquals(json_decode(str_replace('itineraries/a.jpg', $new, $json)), json_decode($stored));

        app(LegacyImageMigrator::class)->rollback(basename(Storage::disk('local')->allFiles('image-migrations')[0]));
        $this->assertEquals(json_decode($json), json_decode(DB::table('itinerary_days')->where('id', $day->id)->value('activities')));
    }

    public function test_limit_unsupported_formats_and_newer_changes_are_respected(): void
    {
        $first = $this->legacyPlaceImage('places/one.jpg');
        $second = $this->legacyPlaceImage('places/two.jpg');
        $gif = $this->legacyPlaceImage('places/three.gif');
        Storage::disk('public')->put('places/three.gif', hex2bin('47494638396101000100800000000000ffffff2c00000000010001000002024401003b'));

        $this->artisan('images:migrate --write --limit=1')->expectsOutputToContain('Limit reached')->assertSuccessful();
        $converted = collect([$first, $second])->filter(fn ($image) => ImageUploadService::dimensions($image->fresh()->image));
        $this->assertCount(1, $converted);

        // The owner replaced the photo after the migration, the rollback must not undo that.
        $converted->first()->update(['image' => 'places/replaced.jpg']);
        $result = app(LegacyImageMigrator::class)->rollback(basename(Storage::disk('local')->allFiles('image-migrations')[0]));
        $this->assertSame(['restored' => 0, 'skipped' => 1], $result);
        $this->assertSame('places/replaced.jpg', $converted->first()->fresh()->image);

        $this->artisan('images:migrate --write')->assertSuccessful();
        $this->assertSame('places/three.gif', $gif->fresh()->image);
    }

    private function legacyPlaceImage(string $path): PlaceImage
    {
        $this->putImage($path, 2400, 1600);

        return PlaceImage::create(['place_id' => $this->makePlace(User::factory()->create())->id, 'image' => $path, 'is_primary' => true]);
    }

    private function putImage(string $path, int $width, int $height): void
    {
        $file = UploadedFile::fake()->image('photo.jpg', $width, $height);
        Storage::disk('public')->put($path, file_get_contents($file->getPathname()));
    }
}
