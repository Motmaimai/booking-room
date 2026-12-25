<?php

namespace Tests\Feature\Services;

use App\Services\Media\ImageUploadService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\TestCase;

class ImageUploadServiceTest extends TestCase
{
    public function test_checkin_writes_responsive_variants_and_preserves_aspect_ratio(): void
    {
        Storage::fake('public');
        $path = app(ImageUploadService::class)->store(UploadedFile::fake()->image('photo.jpg', 2048, 1024), 'checkin', 'images.0');

        $this->assertDimensions($path, 1920, 960);
        $this->assertDimensions(ImageUploadService::variantPath($path, 320), 320, 160);
        $this->assertDimensions(ImageUploadService::variantPath($path, 768), 768, 384);
        $this->assertSame('places/legacy.jpg', ImageUploadService::variantPath('places/legacy.jpg', 320));
    }

    public function test_invalid_mime_size_and_pixel_count_fail_before_publication(): void
    {
        Storage::fake('public');
        config(['image.max_pixels' => 10_000]);
        $uploads = [
            UploadedFile::fake()->createWithContent('fake.jpg', '<svg xmlns="http://www.w3.org/2000/svg"/>'),
            UploadedFile::fake()->image('too-big.jpg')->size(5121),
            UploadedFile::fake()->image('pixels.jpg', 101, 100),
            UploadedFile::fake()->createWithContent('mobile.heic', 'HEIC unsupported'),
        ];

        foreach ($uploads as $file) {
            try {
                app(ImageUploadService::class)->store($file, 'checkin', 'images.0');
                $this->fail('Invalid upload was accepted.');
            } catch (ValidationException $failure) {
                $this->assertArrayHasKey('images.0', $failure->errors());
            }
        }
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_batch_failure_removes_only_new_files_and_their_variants(): void
    {
        Storage::fake('public')->put('places/legacy.jpg', 'legacy');
        $file = UploadedFile::fake()->image('photo.jpg', 1200, 800);

        try {
            app(ImageUploadService::class)->persist([[$file, 'checkin', 'images.0']], function (array $paths) {
                Storage::disk('public')->assertExists(ImageUploadService::variantPath($paths[0], 320));

                throw new RuntimeException('Database write failed');
            });
            $this->fail('Persistence failure was suppressed.');
        } catch (RuntimeException $failure) {
            $this->assertSame('Database write failed', $failure->getMessage());
        }
        $this->assertSame(['places/legacy.jpg'], Storage::disk('public')->allFiles());
    }

    public function test_transparency_and_orientation_survive_processing(): void
    {
        Storage::fake('public');
        $png = imagecreatetruecolor(600, 300);
        imagealphablending($png, false);
        imagesavealpha($png, true);
        imagefill($png, 0, 0, imagecolorallocatealpha($png, 0, 0, 0, 127));
        ob_start();
        imagepng($png);
        $file = UploadedFile::fake()->createWithContent('transparent.png', ob_get_clean());
        $path = app(ImageUploadService::class)->store($file, 'avatar', 'avatar');
        $output = imagecreatefromstring(Storage::disk('public')->get($path));
        $this->assertSame(127, imagecolorsforindex($output, imagecolorat($output, 0, 0))['alpha']);
        $this->assertDimensions($path, 512, 256);

        $jpegFile = UploadedFile::fake()->image('rotate.jpg', 100, 60);
        $jpeg = file_get_contents($jpegFile->getPathname());
        $exif = "Exif\0\0II".pack('vVv', 42, 8, 1).pack('vvVvvV', 0x0112, 3, 1, 6, 0, 0);
        $source = substr($jpeg, 0, 2)."\xff\xe1".pack('n', strlen($exif) + 2).$exif.substr($jpeg, 2);
        $path = app(ImageUploadService::class)->store(UploadedFile::fake()->createWithContent('rotate.jpg', $source), 'checkin', 'images.0');
        $this->assertDimensions($path, 60, 100);
        $this->assertStringNotContainsString("Exif\0\0", Storage::disk('public')->get($path));
    }

    public function test_gif_frames_are_preserved_and_bounded(): void
    {
        Storage::fake('public');
        $header = hex2bin('47494638396101000100800000000000ffffff');
        $frame = hex2bin('2c0000000001000100000202440100');
        $source = $header.$frame.$frame."\x3b";
        $file = UploadedFile::fake()->createWithContent('animation.gif', $source);
        $path = app(ImageUploadService::class)->store($file, 'checkin', 'images.0');
        $this->assertSame($source, Storage::disk('public')->get($path));

        config(['image.max_frames' => 1]);
        $this->expectException(ValidationException::class);
        app(ImageUploadService::class)->store($file, 'checkin', 'images.0');
    }

    public function test_a_profile_can_store_to_a_private_filesystem_disk(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $path = app(ImageUploadService::class)->store(
            UploadedFile::fake()->image('private.png'), 'banner', 'image', 'local', 'drafts', 'private',
        );

        $this->assertStringStartsWith('drafts/', $path);
        Storage::disk('local')->assertExists($path);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_phone_photo_with_color_profile_is_resized_stripped_and_keeps_its_profile(): void
    {
        Storage::fake('public');
        $profile = $this->fakeColorProfile('RGB ');
        $source = $this->phoneJpeg($profile, 4032, 3024);
        $path = app(ImageUploadService::class)->store(UploadedFile::fake()->createWithContent('IMG_0001.jpg', $source), 'checkin', 'images.0');

        $this->assertStringEndsWith('.webp', $path);
        $this->assertDimensions($path, 1920, 1440);
        $this->assertDimensions(ImageUploadService::variantPath($path, 320), 320, 240);
        $this->assertDimensions(ImageUploadService::variantPath($path, 768), 768, 576);
        foreach ([$path, ImageUploadService::variantPath($path, 320), ImageUploadService::variantPath($path, 768)] as $stored) {
            $bytes = Storage::disk('public')->get($stored);
            $this->assertStringContainsString('ICCP'.pack('V', strlen($profile)).$profile, $bytes);
            $this->assertStringNotContainsString('GPS-SECRET', $bytes);
            $this->assertSame(strlen($bytes) - 8, unpack('V', $bytes, 4)[1]);
            $this->assertNotFalse(imagecreatefromstring($bytes));
        }

        // A stored file can be uploaded again without losing the profile.
        $again = app(ImageUploadService::class)->store(
            UploadedFile::fake()->createWithContent('again.webp', Storage::disk('public')->get($path)), 'avatar', 'avatar',
        );
        $this->assertDimensions($again, 512, 384);
        $this->assertStringContainsString($profile, Storage::disk('public')->get($again));
    }

    public function test_color_profile_of_another_color_space_is_dropped(): void
    {
        Storage::fake('public');
        $source = $this->phoneJpeg($this->fakeColorProfile('CMYK'), 2400, 1200);
        $path = app(ImageUploadService::class)->store(UploadedFile::fake()->createWithContent('print.jpg', $source), 'checkin', 'images.0');

        $this->assertDimensions($path, 1920, 960);
        $this->assertStringNotContainsString('ICCP', Storage::disk('public')->get($path));
    }

    public function test_every_display_profile_gets_variants_up_to_its_own_width(): void
    {
        Storage::fake('public');
        $images = app(ImageUploadService::class);
        foreach (['itinerary_cover', 'itinerary_activity', 'cover', 'hotel', 'room', 'review'] as $profile) {
            $path = $images->store(UploadedFile::fake()->image('photo.jpg', 1500, 1000), $profile, 'image');

            $this->assertSame([1500, 1000], ImageUploadService::dimensions($path));
            foreach ([320 => 213, 768 => 512, 1280 => 853] as $width => $height) {
                $this->assertNotSame($path, ImageUploadService::variantPath($path, $width));
                $this->assertDimensions(ImageUploadService::variantPath($path, $width), $width, $height);
            }
            $this->assertStringEndsWith("$path 1500w", ImageUploadService::srcset($path));
        }

        $small = $images->store(UploadedFile::fake()->image('small.jpg', 300, 200), 'hotel', 'image');
        $this->assertSame($small, ImageUploadService::variantPath($small, 320));
        $this->assertSame('', ImageUploadService::srcset($small));
        $logo = $images->store(UploadedFile::fake()->image('logo.png', 500, 500), 'logo', 'image');
        $this->assertNull(ImageUploadService::dimensions($logo));
    }

    public function test_removing_an_image_removes_its_variants(): void
    {
        Storage::fake('public');
        $images = app(ImageUploadService::class);
        try {
            $images->persist([[UploadedFile::fake()->image('photo.jpg', 1500, 1000), 'hotel', 'image']], function () {
                $this->assertCount(4, Storage::disk('public')->allFiles('hotels'));

                throw new RuntimeException('Database write failed');
            });
        } catch (RuntimeException) {
        }
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_responsive_image_component_handles_new_previous_and_legacy_paths(): void
    {
        $uuid = '0b0f7a52-5d0c-4e0e-9a51-3f1f0c0d9e11';
        $render = fn (string $path, string $extra = '') => (string) $this->blade(
            '<x-common.responsive-image :path="$path" sizes="50vw" :alt="$alt" '.$extra.' />', ['path' => $path, 'alt' => 'A "quoted" name'],
        );

        config(['filesystems.disks.public.url' => 'http://'.request()->getHttpHost().'/storage']);
        Storage::forgetDisk('public');
        $new = $render("hotels/v2-1500x1000-$uuid.webp");
        $this->assertStringContainsString("hotels/v2-1500x1000-$uuid-768.webp\"", $new);
        $this->assertStringContainsString("v2-1500x1000-$uuid-1280.webp 1280w, ", $new);
        $this->assertStringContainsString("v2-1500x1000-$uuid.webp 1500w", $new);
        $this->assertStringNotContainsString('http://', $new);
        $this->assertStringContainsString('sizes="auto, 50vw"', $new);
        $this->assertStringContainsString('width="1500" height="1000"', $new);
        $this->assertStringContainsString('loading="lazy"', $new);
        $this->assertStringContainsString('alt="A &quot;quoted&quot; name"', $new);

        $priority = $render("hotels/v2-1500x1000-$uuid.webp", 'priority');
        $this->assertStringContainsString('fetchpriority="high"', $priority);
        $this->assertStringNotContainsString('lazy', $priority);

        $this->assertStringContainsString("v1v-$uuid-768.webp 768w\"", $render("places/v1v-$uuid.webp"));
        $legacy = $render('places/legacy.jpg');
        $this->assertStringContainsString('places/legacy.jpg"', $legacy);
        $this->assertStringNotContainsString('srcset', $legacy);
    }

    private function fakeColorProfile(string $space): string
    {
        return str_pad(str_repeat("\0", 16).$space.str_repeat("\0", 16).'acsp', 547, 'p');
    }

    /** JPEG with EXIF and an ICC profile split over two segments. */
    private function phoneJpeg(string $profile, int $width, int $height): string
    {
        $file = UploadedFile::fake()->image('photo.jpg', $width, $height);
        $jpeg = file_get_contents($file->getPathname());
        $segments = "\xff\xe1".pack('n', 18).'Exif'."\0\0".'GPS-SECRET';
        foreach (str_split($profile, 300) as $index => $part) {
            $segments .= "\xff\xe2".pack('n', strlen($part) + 16)."ICC_PROFILE\0".chr($index + 1).chr(2).$part;
        }

        return substr($jpeg, 0, 2).$segments.substr($jpeg, 2);
    }

    private function assertDimensions(string $path, int $width, int $height): void
    {
        $info = getimagesizefromstring(Storage::disk('public')->get($path));
        $this->assertSame([$width, $height], array_slice($info, 0, 2));
    }
}
