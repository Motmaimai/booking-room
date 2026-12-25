<?php

namespace App\Console\Commands;

use App\Services\Media\LegacyImageMigrator;
use Illuminate\Console\Command;
use Illuminate\Support\Number;
use RuntimeException;

class MigrateLegacyImages extends Command
{
    protected $signature = 'images:migrate
        {--write : Store the new files and update the database, without it nothing changes}
        {--profile=* : Image profiles to process, all when omitted}
        {--limit=200 : Maximum images to convert in this run}
        {--rollback= : Restore the paths recorded in this manifest}';

    protected $description = 'Give previously uploaded images resized copies and variants, keeping the original files';

    public function handle(LegacyImageMigrator $migrator): int
    {
        if ($manifest = $this->option('rollback')) {
            try {
                $result = $migrator->rollback($manifest);
            } catch (RuntimeException $failure) {
                $this->error($failure->getMessage());

                return self::FAILURE;
            }
            $this->info("Restored {$result['restored']} references, skipped {$result['skipped']}.");

            return self::SUCCESS;
        }

        $profiles = $this->option('profile') ?: array_keys(LegacyImageMigrator::SOURCES);
        $limit = filter_var($this->option('limit'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($limit === false || array_diff($profiles, array_keys(LegacyImageMigrator::SOURCES))) {
            $this->error('Use a positive limit and profiles from: '.implode(', ', array_keys(LegacyImageMigrator::SOURCES)).'.');

            return self::INVALID;
        }

        $manifest = $this->option('write') ? now()->format('Ymd-His') : null;
        $rows = [];
        $converted = 0;
        foreach ($profiles as $profile) {
            $totals = ['converted' => 0, 'skipped' => 0, 'before' => 0, 'after' => 0];
            if ($converted < $limit) {
                foreach ($migrator->migrate($profile, $manifest) as $result) {
                    $totals[$result['status']]++;
                    $totals['before'] += $result['before'];
                    $totals['after'] += $result['after'];
                    if ($result['status'] === 'skipped') {
                        $this->warn("{$result['path']}: {$result['reason']}");
                    } elseif (++$converted >= $limit) {
                        break;
                    }
                }
            }
            $rows[] = [$profile, $totals['converted'], $totals['skipped'], Number::fileSize($totals['before'], 1), Number::fileSize($totals['after'], 1)];
        }

        $this->table(['Profile', 'Converted', 'Skipped', 'Before', 'After (without variants)'], $rows);
        if ($manifest === null) {
            $this->line('Preview only, nothing was changed. Back up the database, then add --write.');
        } elseif ($converted > 0) {
            $this->info("Undo with: php artisan images:migrate --rollback=$manifest");
        }
        if ($converted >= $limit) {
            $this->line('Limit reached, run the command again for the remaining images.');
        }

        return self::SUCCESS;
    }
}
