<?php

namespace App\Services\Media;

use Generator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

/**
 * Gives images stored before the v2 names a resized copy with variants and points the database at it.
 * Original files are never changed or deleted, so every step can be rolled back from its manifest.
 */
class LegacyImageMigrator
{
    /** Table and column by image profile. */
    public const SOURCES = [
        'checkin' => ['place_images', 'image'],
        'itinerary_cover' => ['itineraries', 'thumbnail'],
        'itinerary_activity' => ['itinerary_days', 'activities'],
        'hotel' => ['hotel_images', 'image'],
        'room' => ['room_type_images', 'image'],
        'review' => ['review_images', 'image'],
        'cover' => ['users', 'cover_photo'],
        'avatar' => ['users', 'avatar'],
    ];

    private const MANIFEST_DIRECTORY = 'image-migrations';

    public function __construct(private ImageUploadService $uploads) {}

    /**
     * @param  string|null  $manifest  Manifest name to write changes, null to only preview them.
     * @return Generator<array{path: string, status: string, before: int, after: int, reason?: string}>
     */
    public function migrate(string $profile, ?string $manifest = null): Generator
    {
        [$table, $column] = self::SOURCES[$profile];
        // Rows can share a file, it is converted once.
        $converted = [];
        foreach (DB::table($table)->select('id', $column)->whereNotNull($column)->lazyById(200) as $row) {
            foreach ($this->paths($column, $row->$column) as $path) {
                if (ImageUploadService::dimensions($path)) {
                    continue;
                }
                $result = $converted[$path] ??= $this->convert($path, $profile, $manifest !== null);
                if ($result['status'] === 'converted' && $manifest !== null) {
                    $entry = ['table' => $table, 'column' => $column, 'id' => $row->id, 'old' => $path, 'new' => $result['new']];
                    // Recorded first: an entry whose update never happened is ignored by the rollback.
                    $this->record($manifest, $entry);
                    if (! $this->swap($entry, 'old', 'new')) {
                        $this->uploads->removeUnreferenced($result['new'], dirname($result['new']));
                        unset($converted[$path]);
                        $result = ['status' => 'skipped', 'reason' => 'changed while running', 'before' => 0, 'after' => 0];
                    }
                }

                yield ['path' => $path] + $result;
            }
        }
    }

    /** @return array{restored: int, skipped: int} */
    public function rollback(string $manifest): array
    {
        $disk = Storage::disk('local');
        $file = $this->manifestPath($manifest);
        if (! $disk->exists($file)) {
            throw new RuntimeException("Manifest $manifest does not exist.");
        }
        $restored = $skipped = 0;
        $entries = array_map(fn (string $line) => json_decode($line, true, flags: JSON_THROW_ON_ERROR), array_filter(explode("\n", $disk->get($file))));
        foreach (array_reverse($entries) as $entry) {
            if (Storage::disk('public')->exists($entry['old']) && $this->swap($entry, 'new', 'old')) {
                $restored++;
                $this->uploads->removeUnreferenced($entry['new'], dirname($entry['new']));
            } else {
                $skipped++;
            }
        }

        return compact('restored', 'skipped');
    }

    public function manifestPath(string $manifest): string
    {
        return self::MANIFEST_DIRECTORY.'/'.basename($manifest, '.jsonl').'.jsonl';
    }

    private function convert(string $path, string $profile, bool $write): array
    {
        $skip = fn (string $reason, int $bytes = 0) => ['status' => 'skipped', 'reason' => $reason, 'before' => $bytes, 'after' => $bytes];
        if (dirname($path) !== config("image.profiles.$profile.directory")) {
            return $skip('outside the upload directory');
        }
        $source = null;
        try {
            $source = Storage::disk('public')->get($path);
            if ($source === null) {
                return $skip('file missing');
            }
            if ($write) {
                $new = $this->uploads->storeAgain($source, $profile);

                return $new === null ? $skip('format kept as uploaded', strlen($source))
                    : ['status' => 'converted', 'new' => $new, 'before' => strlen($source), 'after' => Storage::disk('public')->size($new)];
            }
            $preview = $this->uploads->preview($source, $profile, strlen($source));

            return $preview['has_variants']
                ? ['status' => 'converted', 'before' => strlen($source), 'after' => $preview['output_bytes']]
                : $skip('format kept as uploaded', strlen($source));
        } catch (ValidationException $failure) {
            return $skip($failure->getMessage(), strlen((string) $source));
        } catch (Throwable $failure) {
            report($failure);

            return $skip('read or encode failed', strlen((string) $source));
        }
    }

    /** Replaces one path in one record, only while the record still holds the expected path. */
    private function swap(array $entry, string $from, string $to): bool
    {
        ['table' => $table, 'column' => $column, 'id' => $id] = $entry;

        return DB::transaction(function () use ($table, $column, $id, $entry, $from, $to) {
            $value = DB::table($table)->where('id', $id)->lockForUpdate()->value($column);
            if ($value === null || ! in_array($entry[$from], $this->paths($column, $value), true)) {
                return false;
            }
            if ($column === 'activities') {
                // Decoded as objects so that empty objects are written back unchanged.
                $activities = json_decode($value, flags: JSON_THROW_ON_ERROR);
                foreach ($activities as $activity) {
                    if (isset($activity->thumbnail)) {
                        $replace = fn ($path) => $path === $entry[$from] ? $entry[$to] : $path;
                        $activity->thumbnail = match (true) {
                            is_array($activity->thumbnail) => array_map($replace, $activity->thumbnail),
                            is_object($activity->thumbnail) => (object) array_map($replace, (array) $activity->thumbnail),
                            default => $replace($activity->thumbnail),
                        };
                    }
                }
                $updated = json_encode($activities, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION);
            } else {
                $updated = $entry[$to];
            }

            return DB::table($table)->where('id', $id)->update([$column => $updated]) === 1;
        });
    }

    /** @return array<int, string> */
    private function paths(string $column, string $value): array
    {
        if ($column !== 'activities') {
            return $value === '' ? [] : [$value];
        }
        $paths = [];
        foreach (json_decode($value, true) ?: [] as $activity) {
            foreach ((array) ($activity['thumbnail'] ?? []) as $path) {
                if (is_string($path) && $path !== '') {
                    $paths[] = $path;
                }
            }
        }

        return array_values(array_unique($paths));
    }

    private function record(string $manifest, array $entry): void
    {
        $disk = Storage::disk('local');
        $disk->makeDirectory(self::MANIFEST_DIRECTORY);
        $line = json_encode($entry, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES)."\n";
        if (file_put_contents($disk->path($this->manifestPath($manifest)), $line, FILE_APPEND | LOCK_EX) === false) {
            throw new RuntimeException('Unable to write the rollback manifest.');
        }
    }
}
