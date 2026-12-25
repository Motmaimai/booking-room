<?php

namespace App\Services\Media;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class ImageUploadService
{
    private const VARIANT_WIDTHS = [320, 768, 1280];

    private const MAX_COLOR_PROFILE_BYTES = 65536;

    private const FORMATS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
        'image/bmp' => 'bmp',
        'image/x-ms-bmp' => 'bmp',
    ];

    public static function rules(string $profile, bool $required = true): array
    {
        return ['bail', $required ? 'required' : 'nullable', 'image', 'max:'.config("image.profiles.$profile.kib")];
    }

    /**
     * Files written for this operation belong exclusively to it until the callback succeeds.
     *
     * @param  array<array{mixed, string, string}>  $uploads  File, profile and validation field by key.
     */
    public function persist(array $uploads, callable $save): mixed
    {
        if (count($uploads) > config('image.max_batch_files')) {
            $this->invalid($uploads[array_key_first($uploads)][2], __('Too many images in one submission.'));
        }
        $paths = [];
        try {
            foreach ($uploads as $key => [$file, $profile, $field]) {
                $paths[$key] = $this->store($file, $profile, $field);
            }

            return $save($paths);
        } catch (Throwable $failure) {
            $this->discard($paths, 'public');

            throw $failure;
        }
    }

    public function store(mixed $file, string $profile, string $field, string $disk = 'public', ?string $directory = null, ?string $visibility = null): string
    {
        $started = hrtime(true);
        $settings = config("image.profiles.$profile");
        $limit = $settings['kib'] * 1024;
        if (! $file instanceof UploadedFile || ! $file->isValid() || $file->getSize() > $limit) {
            $this->invalid($field, __('Choose a valid image smaller than :size KiB.', ['size' => $settings['kib']]));
        }

        $stream = method_exists($file, 'readStream') ? $file->readStream() : @fopen($file->getPathname(), 'rb');
        if (! is_resource($stream)) {
            $this->invalid($field, __('The uploaded image could not be read.'));
        }
        try {
            $source = stream_get_contents($stream, $limit + 1);
        } finally {
            fclose($stream);
        }
        if ($source === false || strlen($source) > $limit) {
            $this->invalid($field, __('The uploaded image exceeds the file size limit.'));
        }

        [$bytes, $extension, $variants] = $this->prepare($source, $profile, $field);
        if ($disk !== 'public' || ($directory ?? $settings['directory']) !== $settings['directory']) {
            $variants = null;
        }
        $path = $this->publish($bytes, $extension, $variants, $disk, $directory ?? $settings['directory'], $visibility);

        if (config('image.metrics_enabled')) {
            rescue(fn () => Log::info('Image stored', [
                'profile' => $profile, 'disk' => $disk, 'format' => $extension,
                'input_bytes' => strlen($source), 'output_bytes' => strlen($bytes),
                'variant_bytes' => array_sum(array_map(strlen(...), $variants ?? [])),
                'elapsed_ms' => round((hrtime(true) - $started) / 1_000_000, 1),
            ]), report: false);
        }

        return $path;
    }

    /** Name, main file and variants. The main file is written last, so a path that exists is complete. */
    private function publish(string $bytes, string $extension, ?array $variants, string $disk, string $directory, ?string $visibility): string
    {
        $info = getimagesizefromstring($bytes);
        // The v2 name records the size, which tells views the dimensions and the variants that exist.
        $prefix = $variants === null ? 'v1-' : "v2-{$info[0]}x{$info[1]}-";
        $path = trim($directory, '/').'/'.$prefix.Str::uuid().'.'.$extension;
        try {
            foreach ($variants ?? [] as $width => $variant) {
                $this->write($disk, self::variantPath($path, $width), $variant, 'image/webp', $visibility);
            }
            $this->write($disk, $path, $bytes, $info['mime'], $visibility);
        } catch (Throwable $failure) {
            $this->discard([$path], $disk);

            throw $failure;
        }

        return $path;
    }

    /** Stores an already accepted image again with variants. Returns null when its format has to stay as it is. */
    public function storeAgain(string $source, string $profile): ?string
    {
        [$bytes, $extension, $variants] = $this->prepare($source, $profile, 'image', strlen($source));

        return $variants === null
            ? null
            : $this->publish($bytes, $extension, $variants, 'public', config("image.profiles.$profile.directory"), null);
    }

    public function preview(string $source, string $profile, ?int $maxBytes = null): array
    {
        [$bytes, $extension, $variants] = $this->prepare($source, $profile, 'image', $maxBytes);
        [$width, $height] = getimagesizefromstring($bytes);

        return [
            'source_bytes' => strlen($source),
            'output_bytes' => strlen($bytes),
            'variant_bytes' => array_sum(array_map(strlen(...), $variants ?? [])),
            'has_variants' => $variants !== null,
            'format' => $extension,
            'width' => $width,
            'height' => $height,
        ];
    }

    public function storeAttachment(UploadedFile $file, string $field, string $disk, ?string $directory, string $visibility): string
    {
        if (str_starts_with((string) $file->getMimeType(), 'image/')
            || preg_match('/\.(jpe?g|png|webp|gif|bmp|svgz?|avif|heic|heif|tiff?)$/iD', $file->getClientOriginalName())) {
            return $this->store($file, 'attachment', $field, $disk, $directory, $visibility);
        }

        $path = $file->store($directory ?? '', ['disk' => $disk, 'visibility' => $visibility]);
        if ($path === false) {
            throw new RuntimeException('Unable to store attachment.');
        }

        return $path;
    }

    private function prepare(string $source, string $profile, string $field, ?int $maxBytes = null): array
    {
        $settings = config("image.profiles.$profile");
        if (strlen($source) > ($maxBytes ?? $settings['kib'] * 1024)) {
            $this->invalid($field, __('The uploaded image exceeds the file size limit.'));
        }
        $info = @getimagesizefromstring($source);
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($source);
        if (! $info || ! isset(self::FORMATS[$mime]) || (self::FORMATS[$info['mime']] ?? null) !== self::FORMATS[$mime]) {
            $this->invalid($field, __('Choose a JPEG, PNG, WebP, GIF or BMP image. HEIC is unsupported on this server.'));
        }
        $edge = max($info[0], $info[1]);
        if (min($info[0], $info[1]) < 1 || $edge > config('image.max_dimension') || $info[0] * $info[1] > config('image.max_pixels')) {
            $this->invalid($field, __('The uploaded image exceeds the allowed pixel dimensions.'));
        }
        $memoryLimit = ini_parse_quantity(ini_get('memory_limit'));
        if ($memoryLimit > 0 && memory_get_usage(true) + 6 * $info[0] * $info[1] + 16 * 1024 * 1024 > $memoryLimit) {
            $this->invalid($field, __('The uploaded image is too large to process on this server.'));
        }

        $extension = self::FORMATS[$mime];
        if ($extension === 'gif' || $extension === 'png' || $extension === 'webp') {
            $frames = $this->frameCount($source, $extension, $info[0], $info[1]);
            if ($frames < 1 || $frames > config('image.max_frames')
                || ($frames > 1 && $frames * $info[0] * $info[1] > config('image.max_animation_pixels'))) {
                $this->invalid($field, __('The image has too many animation frames or is invalid.'));
            }
        }
        [$bytes, $extension] = $this->process($source, $extension, $edge, $settings, $field);
        return [$bytes, $extension, ($settings['variants'] ?? false) ? $this->variants($bytes, $extension) : null];
    }

    /** Path of the variant with exactly this width, or the image itself when there is none. */
    public static function variantPath(string $path, int $width): string
    {
        return self::variantPaths($path)[$width] ?? $path;
    }

    /** @return array{int, int}|null Width and height, known only for images stored with a v2 name. */
    public static function dimensions(string $path): ?array
    {
        return preg_match('~^[a-z-]+/v2-(\d+)x(\d+)-[a-f0-9-]{36}\.[a-z]+$~D', $path, $match)
            ? [(int) $match[1], (int) $match[2]]
            : null;
    }

    public static function srcset(string $path): string
    {
        $candidates = self::variantPaths($path);
        if ($candidates && $dimensions = self::dimensions($path)) {
            $candidates[$dimensions[0]] = $path;
        }

        return implode(', ', array_map(
            fn (string $candidate, int $width) => self::publicUrl($candidate)." {$width}w",
            $candidates,
            array_keys($candidates),
        ));
    }

    /** @return array<int, string> Path by width. */
    private static function variantPaths(string $path): array
    {
        if ($dimensions = self::dimensions($path)) {
            $widths = array_filter(self::VARIANT_WIDTHS, fn (int $width) => $width < $dimensions[0]);
        } elseif (preg_match('~^places/v1v-[a-f0-9-]{36}\.[a-z]+$~D', $path)) {
            $widths = [320, 768];
        } else {
            return [];
        }
        $name = pathinfo($path, PATHINFO_DIRNAME).'/'.pathinfo($path, PATHINFO_FILENAME);

        return array_combine($widths, array_map(fn (int $width) => "$name-$width.webp", $widths));
    }

    public static function publicUrl(string $path): string
    {
        $url = Storage::disk('public')->url($path);

        return str_starts_with($url, '/') || preg_match('~^https?://~i', $url) ? $url : asset('storage/'.$path);
    }

    public function removeUnreferenced(string $path, string $directory): void
    {
        $name = basename($path);
        if ($path !== "$directory/$name" || ! preg_match('/^[a-zA-Z0-9_-]+\.[a-zA-Z0-9]+$/D', $name)) {
            return;
        }
        $references = [
            'users' => ['avatar', 'cover_photo'],
            'place_images' => ['image'],
            'hotel_images' => ['image'],
            'room_type_images' => ['image'],
            'review_images' => ['image'],
            'itineraries' => ['thumbnail'],
            'itinerary_days' => ['activities'],
            'blog_posts' => ['banner', 'content'],
            'blog_authors' => ['photo'],
            'blog_categories' => ['description'],
            'settings' => ['payload'],
        ];
        // Match escaped JSON paths, full URLs, and references to generated variants.
        $name = pathinfo($name, PATHINFO_FILENAME);
        try {
            foreach ($references as $table => $columns) {
                $query = DB::table($table);
                foreach ($columns as $column) {
                    $query->orWhere($column, 'like', "%$name%");
                }
                if ($query->exists()) {
                    return;
                }
            }
            $this->discard([$path], 'public');
        } catch (Throwable $failure) {
            report($failure);
        }
    }

    /** @return array<int, string>|null Encoded variants by width, or null when the format has to stay as uploaded. */
    private function variants(string $bytes, string $extension): ?array
    {
        $info = getimagesizefromstring($bytes);
        if (! function_exists('imagewebp') || ! in_array($extension, ['jpg', 'png', 'webp'], true)
            || str_contains($bytes, 'ANIM') || str_contains($bytes, 'acTL') || str_contains($bytes, 'cICP')) {
            return null;
        }
        $widths = array_filter(self::VARIANT_WIDTHS, fn (int $width) => $width < $info[0]);
        if (! $widths) {
            return [];
        }

        $source = @imagecreatefromstring($bytes);
        if (! $source) {
            return null;
        }
        $profile = $this->colorProfile($bytes, $extension);
        $variants = [];
        foreach ($widths as $width) {
            $height = max(1, (int) round($info[1] * $width / $info[0]));
            $image = imagecreatetruecolor($width, $height);
            imagealphablending($image, false);
            imagesavealpha($image, true);
            imagecopyresampled($image, $source, 0, 0, 0, 0, $width, $height, $info[0], $info[1]);
            $variants[$width] = $this->embedColorProfile($this->encode($image, 'webp', 80), $profile, $width, $height);
        }

        return $variants;
    }

    private function write(string $disk, string $path, string $bytes, string $mime, ?string $visibility): void
    {
        $options = ['ContentType' => $mime];
        if ($visibility !== null) {
            $options['visibility'] = $visibility;
        }
        if (! Storage::disk($disk)->put($path, $bytes, $options)) {
            throw new RuntimeException('Unable to store processed image.');
        }
    }

    private function frameCount(string $data, string $extension, int $width, int $height): int
    {
        $length = strlen($data);
        if ($extension === 'gif') {
            if ($length < 14) {
                return 0;
            }
            $flags = ord($data[10]);
            $offset = 13 + (($flags & 128) ? 3 * (2 << ($flags & 7)) : 0);
            $frames = 0;
            while ($offset < $length) {
                $block = ord($data[$offset++]);
                if ($block === 0x3b) {
                    return $frames;
                }
                if ($block === 0x2c && $offset + 9 < $length) {
                    $frame = unpack('vleft/vtop/vwidth/vheight', $data, $offset);
                    if ($frame['left'] + $frame['width'] > $width || $frame['top'] + $frame['height'] > $height) {
                        return 0;
                    }
                    $flags = ord($data[$offset + 8]);
                    $offset += 10 + (($flags & 128) ? 3 * (2 << ($flags & 7)) : 0);
                    $frames++;
                } elseif ($block === 0x21 && $offset < $length) {
                    $offset++;
                } else {
                    return 0;
                }
                while ($offset < $length && ($size = ord($data[$offset++])) !== 0) {
                    $offset += $size;
                }
            }

            return 0;
        }

        $offset = $extension === 'png' ? 8 : 12;
        $frames = 0;
        while ($offset + ($extension === 'png' ? 12 : 8) <= $length) {
            if ($extension === 'png') {
                $size = unpack('N', $data, $offset)[1];
                $type = substr($data, $offset + 4, 4);
                if ($type === 'fcTL') {
                    if ($size !== 26 || $offset + 38 > $length) {
                        return 0;
                    }
                    $frame = unpack('Nwidth/Nheight/Nleft/Ntop', $data, $offset + 12);
                    if ($frame['left'] + $frame['width'] > $width || $frame['top'] + $frame['height'] > $height) {
                        return 0;
                    }
                }
                $offset += 12 + $size;
                $frames += (int) ($type === 'fcTL');
            } else {
                $type = substr($data, $offset, 4);
                $size = unpack('V', $data, $offset + 4)[1];
                if ($type === 'ANMF') {
                    if ($size < 16 || $offset + 8 + $size > $length) {
                        return 0;
                    }
                    $frame = [];
                    foreach ([8, 11, 14, 17] as $position) {
                        $frame[] = unpack('V', substr($data, $offset + $position, 3)."\0")[1];
                    }
                    if (2 * $frame[0] + $frame[2] + 1 > $width || 2 * $frame[1] + $frame[3] + 1 > $height) {
                        return 0;
                    }
                }
                $offset += 8 + $size + ($size & 1);
                $frames += (int) ($type === 'ANMF');
            }
        }

        return $offset === $length ? max(1, $frames) : 0;
    }

    private function process(string $source, string $extension, int $edge, array $settings, string $field): array
    {
        // GD ignores ICC profiles, so the profile is carried over to the WebP output. PNG output cannot carry it.
        $profile = $this->colorProfile($source, $extension);
        // Retain formats GD would flatten.
        $preserve = $extension === 'gif'
            || ($extension === 'webp' && str_contains($source, 'ANIM'))
            || ($extension === 'png' && (str_contains($source, 'acTL') || str_contains($source, 'cICP')))
            || ($profile !== null && ($settings['lossless'] ?? false));
        if ($preserve) {
            return [$source, $extension];
        }
        if (! function_exists('imagecreatefromstring')) {
            $this->invalid($field, __('Image processing is temporarily unavailable.'));
        }

        $image = @imagecreatefromstring($source);
        if (! $image) {
            $this->invalid($field, __('The uploaded image could not be decoded.'));
        }
        if (! imageistruecolor($image)) {
            imagepalettetotruecolor($image);
        }
        $orientation = 1;
        if ($extension === 'jpg' && function_exists('exif_read_data') && str_contains($source, "Exif\0\0")) {
            $stream = fopen('php://memory', 'w+b');
            try {
                fwrite($stream, $source);
                rewind($stream);
                $orientation = (int) (@exif_read_data($stream)['Orientation'] ?? 1);
            } finally {
                fclose($stream);
            }
            $image = $this->orient($image, $orientation);
        }

        $scale = min(1, $settings['edge'] / $edge);
        $width = max(1, (int) round(imagesx($image) * $scale));
        $height = max(1, (int) round(imagesy($image) * $scale));
        if ($scale < 1) {
            $resized = imagecreatetruecolor($width, $height);
            imagealphablending($resized, false);
            imagesavealpha($resized, true);
            imagecopyresampled($resized, $image, 0, 0, 0, 0, $width, $height, imagesx($image), imagesy($image));
            $image = $resized;
        }
        imagesavealpha($image, true);

        $sensitive = match ($extension) {
            'jpg' => str_contains($source, "Exif\0\0") || str_contains($source, 'http://ns.adobe.com/xap') || str_contains($source, 'Photoshop 3.0'),
            'png' => str_contains($source, 'eXIf') || str_contains($source, 'iTXt') || str_contains($source, 'zTXt') || str_contains($source, 'tEXt'),
            'webp' => str_contains($source, 'EXIF') || str_contains($source, 'XMP '),
            default => false,
        };
        if ($scale === 1 && ! $sensitive && $extension === 'webp') {
            return [$source, $extension];
        }

        $output = ($settings['lossless'] ?? false) || ! function_exists('imagewebp')
            ? ($extension === 'jpg' && ! ($settings['lossless'] ?? false) ? 'jpg' : 'png')
            : 'webp';
        $bytes = $this->encode($image, $output, $settings['quality']);
        if ($output === 'webp') {
            $bytes = $this->embedColorProfile($bytes, $profile, $width, $height);
        }
        if ($scale === 1 && ! $sensitive && ($settings['lossless'] ?? false) && $extension === 'png') {
            return strlen($source) < strlen($bytes) ? [$source, $extension] : [$bytes, $output];
        }
        if ($scale === 1 && ! $sensitive && ! ($settings['lossless'] ?? false) && strlen($bytes) >= strlen($source)) {
            return [$source, $extension];
        }

        return [$bytes, $output];
    }

    private function colorProfile(string $source, string $extension): ?string
    {
        $profile = '';
        if ($extension === 'jpg') {
            $parts = [];
            $offset = 0;
            while (($offset = strpos($source, "ICC_PROFILE\0", $offset)) !== false) {
                if ($offset + 14 > strlen($source)) {
                    break;
                }
                $length = unpack('n', $source, $offset - 2)[1];
                // Embedded secondary images can repeat the segments, the first set belongs to the photo.
                $parts[ord($source[$offset + 12])] ??= substr($source, $offset + 14, max(0, $length - 16));
                $offset += 14;
            }
            ksort($parts);
            $profile = implode('', $parts);
        } elseif ($extension === 'png' && ($offset = strpos($source, 'iCCP')) !== false) {
            $data = substr($source, $offset + 4, unpack('N', $source, $offset - 4)[1]);
            $name = strpos($data, "\0");
            $profile = $name === false ? '' : (string) @gzuncompress(substr($data, $name + 2), self::MAX_COLOR_PROFILE_BYTES);
        } elseif ($extension === 'webp' && substr($source, 12, 4) === 'VP8X' && substr($source, 30, 4) === 'ICCP') {
            $profile = substr($source, 38, unpack('V', $source, 34)[1]);
        }

        // GD always decodes to RGB, profiles of other color spaces no longer apply.
        return strlen($profile) >= 128 && strlen($profile) <= self::MAX_COLOR_PROFILE_BYTES
            && substr($profile, 16, 4) === 'RGB ' && substr($profile, 36, 4) === 'acsp' ? $profile : null;
    }

    private function embedColorProfile(string $webp, ?string $profile, int $width, int $height): string
    {
        $type = substr($webp, 12, 4);
        if ($profile === null || ! in_array($type, ['VP8 ', 'VP8X'], true)) {
            return $webp;
        }
        $flags = 0x20;
        $chunks = substr($webp, 12);
        if ($type === 'VP8X') {
            $flags |= ord($webp[20]);
            $chunks = substr($webp, 30);
        }
        $body = 'WEBPVP8X'.pack('VV', 10, $flags).substr(pack('V', $width - 1), 0, 3).substr(pack('V', $height - 1), 0, 3)
            .'ICCP'.pack('V', strlen($profile)).$profile.(strlen($profile) % 2 ? "\0" : '').$chunks;

        return 'RIFF'.pack('V', strlen($body)).$body;
    }

    private function encode(GdImage $image, string $output, int $quality): string
    {
        ob_start();
        try {
            $encoded = match ($output) {
                'webp' => imagewebp($image, null, $quality),
                'jpg' => imagejpeg($image, null, $quality),
                'png' => imagepng($image),
            };
        } finally {
            $bytes = ob_get_clean();
        }
        $result = $encoded ? @getimagesizefromstring($bytes) : false;
        if (! $result || $result[0] !== imagesx($image) || $result[1] !== imagesy($image) || self::FORMATS[$result['mime']] !== $output) {
            throw new RuntimeException('Unable to encode processed image.');
        }
        return $bytes;
    }

    private function orient(GdImage $image, int $orientation): GdImage
    {
        if (in_array($orientation, [2, 5, 7], true)) {
            imageflip($image, IMG_FLIP_HORIZONTAL);
        } elseif ($orientation === 4) {
            imageflip($image, IMG_FLIP_VERTICAL);
        }
        $angle = match ($orientation) {
            3 => 180,
            5, 8 => 90,
            6, 7 => -90,
            default => 0,
        };

        return $angle === 0 ? $image : imagerotate($image, $angle, 0);
    }

    private function discard(array $paths, string $disk): void
    {
        foreach ($paths as $path) {
            try {
                Storage::disk($disk)->delete([$path, ...array_values(self::variantPaths($path))]);
            } catch (Throwable $failure) {
                report($failure);
            }
        }
    }

    private function invalid(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
