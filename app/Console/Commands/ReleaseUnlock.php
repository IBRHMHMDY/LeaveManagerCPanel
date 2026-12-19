<?php

// app/Console/Commands/ReleaseUnlock.php
declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\ReleaseEventAction;
use App\Models\AppRelease;
use App\Models\AppReleaseEvent;
use App\Models\AppVersion;
use Illuminate\Console\Command;

final class ReleaseUnlock extends Command
{
    protected $signature = 'release:unlock
{--platform= : android or ios, default all}
{--dry-run : show what would change, write nothing}';

    protected $description = 'Emergency: maintenance off, minimum back '
        .'to the lowest published version';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $rows = AppVersion::query()
            ->when(
                $this->option('platform'),
                fn ($query, $platform) => $query
                    ->where('platform', $platform),
            )
            ->get();
        if ($rows->isEmpty()) {
            $this->warn('No app_versions rows found.');

            return self::SUCCESS;
        }
        foreach ($rows as $row) {
            $platform = $row->platform->value;
            $floor = $this->lowestPublished($platform)
            ?? $row->latest_version;
            $before = (string) $row->min_required_version;
            $wasOn = (bool) $row->maintenance_mode;
            $this->line(sprintf(
                '%s: maintenance %s -> off, min %s -> %s',
                $platform,
                $wasOn ? 'on' : 'off',
                $before,
                $floor,
            ));
            if ($dryRun) {
                continue;
            }
            $row->update([
                'maintenance_mode' => false,
                'min_required_version' => $floor,
            ]);
            AppReleaseEvent::query()->create([
                'app_release_id' => $row->current_release_id,
                'platform' => $platform,
                'action' => ReleaseEventAction::Unlock->value,
                'version' => (string) $row->latest_version,
                'previous_version' => null,
                'min_required_version' => $floor,
                'store_url' => $row->store_url,
                'maintenance_mode' => false,
                'note' => 'release:unlock, min was '.$before,
            ]);
        }
        $this->info($dryRun
        ? '[dry-run] nothing written.'
        : 'Unlocked: maintenance off, minimum lowered.');

        return self::SUCCESS;
    }

    private function lowestPublished(string $platform): ?string
    {
        $versions = AppRelease::query()
            ->where('platform', $platform)
            ->whereNotNull('published_at')
            ->pluck('version')
            ->all();
        if ($versions === []) {
            return null;
        }
        usort($versions, 'version_compare');

        return (string) $versions[0];
    }
}
