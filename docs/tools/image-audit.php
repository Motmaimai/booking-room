<?php

// Run from CLI. Reads local media only; benchmark encodes to memory.
if (PHP_SAPI !== 'cli') {
    exit(1);
}

$root = realpath($argv[1] ?? dirname(__DIR__, 2).'/storage/app/public');
if ($root === false || ! is_dir($root)) {
    fwrite(STDERR, "Media directory unavailable.\n");
    exit(1);
}

$sizes = $hashes = $modules = $extensions = $dimensions = $samples = $paths = [];
$thresholds = array_fill_keys([1, 5, 10, 20], 0);
$oversized = $unreadable = $temporary = $staleTemporary = $variants = 0;
$missingVariants = $invalidVariants = 0;
$verify = in_array('--verify', $argv, true);
$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));

foreach ($files as $file) {
    if (! $file->isFile() || $file->isLink()) {
        continue;
    }

    $path = $file->getPathname();
    $relative = str_replace('\\', '/', substr($path, strlen($root) + 1));
    $module = str_contains($relative, '/') ? explode('/', $relative)[0] : '(root)';
    if ($module === 'livewire-tmp') {
        $temporary++;
        $staleTemporary += (int) ($file->getMTime() < time() - 86400);
    }
    $extension = strtolower($file->getExtension());
    if (! in_array($extension, ['jpg', 'jpeg', 'png', 'webp', 'gif', 'bmp', 'avif', 'heic', 'heif', 'svg', 'tiff', 'tif'], true)) {
        continue;
    }

    $bytes = $file->getSize();
    $paths[$relative] = true;
    $sizes[] = $bytes;
    $modules[$module]['count'] = ($modules[$module]['count'] ?? 0) + 1;
    $modules[$module]['bytes'] = ($modules[$module]['bytes'] ?? 0) + $bytes;
    $extensions[$extension]['count'] = ($extensions[$extension]['count'] ?? 0) + 1;
    $extensions[$extension]['bytes'] = ($extensions[$extension]['bytes'] ?? 0) + $bytes;
    foreach ($thresholds as $mib => &$count) {
        $count += (int) ($bytes > $mib * 1048576);
    }
    unset($count);

    $hash = hash_file('sha256', $path);
    if ($hash !== false) {
        $hashes[$hash]['count'] = ($hashes[$hash]['count'] ?? 0) + 1;
        $hashes[$hash]['bytes'] = $bytes;
    }
    $variant = preg_match('~^(?:places/v1v|[a-z-]+/v2-\d+x\d+)-[a-f0-9-]{36}-(?:320|768|1280)\.webp$~D', $relative);
    $variants += (int) ($variant || preg_match('~(?:^|[/_.-])(?:thumb(?:nail)?|variants?)(?:[/_.-]|$)~i', $relative));
    if ($verify && preg_match('~^((?:places/v1v|[a-z-]+/v2-(\d+)x\d+)-[a-f0-9-]{36})\.[a-z]+$~D', $relative, $parts)) {
        $originalWidth = (int) ($parts[2] ?? 0);
        foreach ($originalWidth ? array_filter([320, 768, 1280], fn ($width) => $width < $originalWidth) : [320, 768] as $variantWidth) {
            $variantPath = $root.'/'.$parts[1].'-'.$variantWidth.'.webp';
            if (! is_file($variantPath)) {
                $missingVariants++;
                continue;
            }
            $variantInfo = @getimagesize($variantPath);
            $invalidVariants += (int) (! $variantInfo || $variantInfo[0] !== $variantWidth || $variantInfo['mime'] !== 'image/webp');
        }
    }
    $info = @getimagesize($path);
    if ($info === false) {
        $unreadable++;
        continue;
    }

    [$width, $height] = $info;
    $edge = max($width, $height);
    $bucket = $edge <= 512 ? '0–512' : ($edge <= 1920 ? '513–1920' : ($edge <= 2560 ? '1921–2560' : '2561+'));
    $dimensions[$bucket] = ($dimensions[$bucket] ?? 0) + 1;
    $limit = ['avatars' => 512, 'places' => 1920, 'covers' => 1920, 'reviews' => 1600, 'settings' => 512][$module] ?? 2560;
    $oversized += (int) ($edge > $limit);
    $group = $module.'/'.$extension.'/'.($width >= $height ? 'landscape' : 'portrait');
    if ($width * $height <= 16000000 && $bytes > ($samples[$group]['bytes'] ?? 0)) {
        $samples[$group] = compact('path', 'width', 'height', 'bytes', 'limit', 'extension', 'module');
    }
}

sort($sizes);
$count = count($sizes);
$total = array_sum($sizes);
$duplicates = array_filter($hashes, fn ($entry) => $entry['count'] > 1);
$referenceCheck = null;
$manifestOption = array_values(array_filter($argv, fn ($arg) => str_starts_with($arg, '--references=')))[0] ?? null;
if (in_array('--local-db', $argv, true)) {
    require dirname(__DIR__, 2).'/vendor/autoload.php';
    $app = require dirname(__DIR__, 2).'/bootstrap/app.php';
    $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    $connectionKey = 'database.connections.'.config('database.default');
    $connection = config($connectionKey);
    if (! $app->environment('local') || ($connection['driver'] ?? null) !== 'mysql'
        || ! in_array($connection['host'] ?? null, ['localhost', '127.0.0.1', '::1'], true)
        || ! empty($connection['url']) || isset($connection['read']) || isset($connection['write'])) {
        fwrite(STDERR, "Local loopback MySQL required for --local-db.\n");
        exit(1);
    }

    config([$connectionKey.'.options' => [PDO::ATTR_TIMEOUT => 5] + ($connection['options'] ?? [])]);
    try {
        Illuminate\Support\Facades\DB::connection()->getPdo();
    } catch (PDOException $exception) {
        fwrite(STDERR, "Local MySQL connection unavailable (code {$exception->getCode()}).\n");
        exit(1);
    }

    $manifest = [];
    $columns = [
        'users' => ['avatar', 'cover_photo'], 'place_images' => ['image'], 'hotel_images' => ['image'],
        'room_type_images' => ['image'], 'review_images' => ['image'], 'itineraries' => ['thumbnail'],
        'blog_posts' => ['banner'], 'blog_authors' => ['photo'], 'itinerary_days' => ['activities'],
    ];
    foreach ($columns as $table => $fields) {
        foreach (Illuminate\Support\Facades\DB::table($table)->select(['id', ...$fields])->lazyById(500, 'id') as $row) {
            foreach ($fields as $field) {
                if ($field === 'activities') {
                    foreach (json_decode($row->activities ?? '[]', true, flags: JSON_THROW_ON_ERROR) ?? [] as $activity) {
                        array_push($manifest, ...(array) ($activity['thumbnail'] ?? []));
                    }
                } else {
                    $manifest[] = $row->{$field};
                }
            }
        }
    }
    foreach (Illuminate\Support\Facades\DB::table('settings')->where('group', 'general')->where('name', 'logo')->pluck('payload') as $payload) {
        $manifest[] = json_decode($payload, true, flags: JSON_THROW_ON_ERROR);
    }
}

if ($manifestOption !== null) {
    $manifest = file(substr($manifestOption, strlen('--references=')), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($manifest === false) {
        exit(1);
    }
}
if (isset($manifest)) {
    $references = [];
    foreach ($manifest as $path) {
        if (! is_string($path)) {
            continue;
        }
        $path = preg_replace('~^/?storage/~', '', trim($path));
        if ($path !== '' && ! str_starts_with($path, '/') && ! str_contains($path, ':')
            && ! str_contains($path, '\\') && ! array_intersect(explode('/', $path), ['.', '..'])) {
            $references[$path] = true;
        }
    }
    $referenceCheck = [
        'distinct_references' => count($references),
        'missing_or_unclassified' => count(array_diff_key($references, $paths)),
        'unreferenced_candidates' => count(array_diff_key($paths, $references)),
    ];
}

echo json_encode([
    'count' => $count, 'bytes' => $total,
    'mean' => $count ? round($total / $count) : null,
    'median' => $count ? ($sizes[intdiv($count - 1, 2)] + $sizes[intdiv($count, 2)]) / 2 : null,
    'p95' => $count ? $sizes[(int) ceil($count * .95) - 1] : null,
    'max' => $count ? max($sizes) : null,
    'modules' => $modules, 'extensions' => $extensions, 'long_edge_px' => $dimensions,
    'over_mib' => $thresholds, 'above_profile_edge' => $oversized, 'unreadable_dimensions' => $unreadable,
    'exact_duplicate_groups' => count($duplicates),
    'exact_duplicate_extra_files' => array_sum(array_column($hashes, 'count')) - count($hashes),
    'exact_duplicate_extra_bytes' => array_sum(array_map(fn ($entry) => ($entry['count'] - 1) * $entry['bytes'], $duplicates)),
    'temporary_files' => $temporary, 'temporary_older_than_24h' => $staleTemporary,
    'variant_name_candidates' => $variants,
    'reference_check' => $referenceCheck,
    'variant_verification' => $verify ? ['missing' => $missingVariants, 'invalid' => $invalidVariants] : null,
], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR).PHP_EOL;

if (! in_array('--benchmark', $argv, true)) {
    exit((int) ($verify && ($missingVariants || $invalidVariants || $unreadable)));
}

if (! function_exists('imagewebp')) {
    fwrite(STDERR, "GD WebP unavailable; benchmark skipped.\n");
    exit(1);
}

ksort($samples);
foreach ($samples as $group => $sample) {
    ['path' => $path, 'width' => $width, 'height' => $height, 'bytes' => $bytes,
        'limit' => $limit, 'extension' => $extension] = $sample;
    if (! in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true)) {
        continue;
    }
    memory_reset_peak_usage();
    $started = hrtime(true);
    $source = @imagecreatefromstring(file_get_contents($path));
    if ($source === false) {
        continue;
    }

    $scale = min(1, $limit / max($width, $height));
    $outWidth = max(1, (int) round($width * $scale));
    $outHeight = max(1, (int) round($height * $scale));
    $image = imagecreatetruecolor($outWidth, $outHeight);
    imagealphablending($image, false);
    imagesavealpha($image, true);
    imagecopyresampled($image, $source, 0, 0, 0, 0, $outWidth, $outHeight, $width, $height);
    $decodeMs = round((hrtime(true) - $started) / 1000000, 1);

    $results = [];
    $formats = ['webp82' => ['imagewebp', 82], 'webp88' => ['imagewebp', 88], 'webp90' => ['imagewebp', 90]];
    if (in_array($extension, ['jpg', 'jpeg'], true)) {
        $formats['jpeg88'] = ['imagejpeg', 88];
    }
    foreach ($formats as $label => [$encode, $quality]) {
        $started = hrtime(true);
        ob_start();
        $success = $encode($image, null, $quality);
        $output = ob_get_clean();
        $elapsed = round((hrtime(true) - $started) / 1000000, 1);
        $results[$label] = $success && @getimagesizefromstring($output)
            ? ['bytes' => strlen($output), 'encode_ms' => $elapsed] : null;
    }
    echo json_encode([$group, $bytes, "{$width}x{$height}", "{$outWidth}x{$outHeight}", $decodeMs,
        memory_get_peak_usage(true), $results], JSON_THROW_ON_ERROR).PHP_EOL;
    unset($source, $image, $output);
}
