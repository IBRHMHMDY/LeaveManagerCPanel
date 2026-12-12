<?php

// app/Console/Commands/PruneInactiveDevices.php
declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Device;
use App\Models\NotificationEvent;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

final class PruneInactiveDevices extends Command
{
    protected $signature = 'devices:prune-inactive
{--days=60 : days since last activity before a device counts as inactive}
{--id= : limit to one device by its table id}
{--dry-run : show what would be deleted, delete nothing}';

    protected $description = 'Delete devices that stopped syncing and their notification events';

    public function handle(): int
    {
        $days = max(1, (int) $this->option('days'));
        $cutoff = now()->subDays($days);
        $dryRun = (bool) $this->option('dry-run');
        $query = Device::query()
            ->when($this->option('id'), fn ($q, $id) => $q->whereKey((int) $id))
            ->where(function ($q) use ($cutoff): void {
                $q->where('last_active_at', '<', $cutoff)
                    ->orWhere(function ($q) use ($cutoff): void {
                        // device never active: fall back to created_at
                        $q->whereNull('last_active_at')
                            ->where('created_at', '<', $cutoff);
                    });
            });
        $matched = (clone $query)->count();
        $this->line('Cutoff: '.$cutoff->toDateTimeString().' ('.$days.' days)');
        $this->line('Matched devices: '.$matched);
        if ($matched === 0) {
            $this->info('Nothing to prune.');

            return self::SUCCESS;
        }
        if ($dryRun) {
            $this->warn('[dry-run] No rows will be deleted.');
        }
        $devices = 0;
        $events = 0;
        $query->chunkById(200, function ($chunk) use ($dryRun, &$devices, &$events): void {
            foreach ($chunk as $device) {
                $eventCount = NotificationEvent::query()
                    ->where('device_id', $device->remote_id)
                    ->count();
                if ($dryRun) {
                    $this->line(sprintf(
                        ' id=%d remote_id=%s last_active_at=%s events=%d',
                        $device->id,
                        $device->remote_id,
                        $device->last_active_at?->toDateTimeString() ?? 'never',
                        $eventCount,
                    ));
                } else {
                    // the row and its events are deleted together or not at all
                    DB::transaction(function () use ($device): void {
                        $device->delete();
                    });
                }
                $devices++;
                $events += $eventCount;
            }
        });
        $verb = $dryRun ? 'would be deleted' : 'deleted';
        $this->info("Devices {$verb}: {$devices}, notification events {$verb}: {$events}");

        return self::SUCCESS;
    }
}
