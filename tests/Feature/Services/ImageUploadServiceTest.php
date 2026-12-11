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

    private function assertDimensions(string $path, int $width, int $height): void
    {
        $info = getimagesizefromstring(Storage::disk('public')->get($path));
        $this->assertSame([$width, $height], array_slice($info, 0, 2));
    }
}
