<?php

namespace App\Console\Commands;

use App\Services\Media\ImageUploadService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use League\Flysystem\FileAttributes;
use Throwable;

class PreviewLegacyImages extends Command
{
    protected $signature = 'images:optimize
        {--dry-run : Preview encodes in memory}
        {--disk=public : Filesystem disk to inspect}
        {--profile=checkin : Image profile}
        {--limit=100 : Maximum legacy files to inspect}
        {--after= : Resume after this disk-relative path}';

    protected $description = 'Estimate image optimization for a batch without writing files or updating references';

    public function handle(ImageUploadService $images): int
    {
        $diskName = (string) $this->option('disk');
        $profile = (string) $this->option('profile');
        $settings = config('image.profiles')[$profile] ?? null;
        $limit = filter_var($this->option('limit'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 500]]);
        if (! $settings || ! array_key_exists($diskName, config('filesystems.disks')) || $limit === false) {
            $this->error('Select a configured disk, a valid image profile, and a limit between 1 and 500.');

            return self::INVALID;
        }

        $disk = Storage::disk($diskName);
        $after = (string) $this->option('after');
        $listing = $disk->getDriver()->listContents($settings['directory'], false)
            ->filter(fn ($entry) => $entry instanceof FileAttributes && strcmp($entry->path(), $after) > 0
                && ! preg_match('~^v[12]v?-~', basename($entry->path()))
                && preg_match('~\.(jpe?g|png|gif|webp|bmp|heic|heif|avif)$~iD', $entry->path()))
            ->sortByPath();
        $rows = [];
        $original = $projected = $failures = 0;
        $maxBytes = $settings['kib'] * 1024;
        $cursor = null;
        foreach ($listing as $entry) {
            if (count($rows) >= $limit) {
                break;
            }
            $cursor = $entry->path();
            try {
                if (($entry->fileSize() ?? $disk->size($cursor)) > $maxBytes) {
                    $rows[] = [$cursor, 'over byte limit', '—', '—'];

                    continue;
                }
                $stream = $disk->readStream($cursor);
                if (! is_resource($stream)) {
                    throw new \RuntimeException('Unable to read image.');
                }
                try {
                    $bytes = stream_get_contents($stream, $maxBytes + 1);
                } finally {
                    fclose($stream);
                }
                if ($bytes === false) {
                    throw new \RuntimeException('Unable to read image.');
                }
                $result = $images->preview($bytes, $profile);
                $output = $result['output_bytes'] + $result['variant_bytes'];
                $original += $result['source_bytes'];
                $projected += $output;
                $rows[] = [$cursor, $result['format'], $result['source_bytes'], $output];
            } catch (ValidationException $failure) {
                $rows[] = [$cursor, $failure->getMessage(), '—', '—'];
            } catch (Throwable $failure) {
                $failures++;
                $rows[] = [$cursor, 'read or encode failed', '—', '—'];
                report($failure);
            }
        }

        $this->table(['Path', 'Result', 'Original bytes', 'Output + variants bytes'], $rows);
        $this->line("Dry run | {$original} B original | {$projected} B projected");
        if ($cursor !== null) {
            $this->line("Resume with --after={$cursor}");
        }

        return $failures ? self::FAILURE : self::SUCCESS;
    }
}
