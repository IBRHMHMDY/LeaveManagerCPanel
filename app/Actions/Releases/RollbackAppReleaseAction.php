<?php

// app/Actions/Releases/RollbackAppReleaseAction.php
declare(strict_types=1);

namespace App\Actions\Releases;

use App\Data\RollbackPreviewData;
use App\Enums\ReleaseEventAction;
use App\Enums\ReleaseStatus;
use App\Models\AppRelease;
use App\Models\AppReleaseEvent;
use App\Models\AppVersion;
use App\Support\VersionNumber;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class RollbackAppReleaseAction
{
    public function preview(AppRelease $release): RollbackPreviewData
    {
        $platform = $release->platform->value;
        $row = AppVersion::query()
            ->where('platform', $platform)
            ->first();
        $previous = $this->previousRelease($release);
        $blocked = match (true) {
            $release->status !== ReleaseStatus::Published => 'Only the published release can be rolled back.',
            $previous === null => 'No earlier published release to go back to.',
            $row === null => 'No App Versions row for '.$platform.'.',
            default => null,
        };
        $recorded = $previous === null
        ? null
        : VersionNumber::normalise($previous->min_required_version);
        $restored = null;
        if ($blocked === null && $row !== null && $previous !== null) {
            $restored = $this->restoredMin($previous, $row);
        }

        return new RollbackPreviewData(
            fromVersion: $release->version,
            toVersion: $previous?->version,
            restoredMin: $restored,
            maintenanceOn: (bool) ($row?->maintenance_mode ?? false),
            minWasRecorded: $recorded !== null,
            blockedReason: $blocked,
        );
    }

    public function execute(AppRelease $release): AppRelease
    {
        return DB::transaction(function () use ($release): AppRelease {
            $platform = $release->platform->value;
            $row = AppVersion::query()
                ->where('platform', $platform)
                ->lockForUpdate()
                ->first();
            $preview = $this->preview($release);
            if (! $preview->allowed()) {
                throw ValidationException::withMessages([
                    'release' => (string) $preview->blockedReason,
                ]);
            }
            $previous = $this->previousRelease($release);
            $maintenance = (bool) $row?->maintenance_mode;
            $row->update([
                'latest_version' => $previous->version,
                'min_required_version' => $preview->restoredMin,
                'store_url' => $previous->store_url ?: $row->store_url,
                'release_notes' => $previous->release_notes,
                'current_release_id' => $previous->id,
                // maintenance_mode is deliberately not in this payload:
                // a rollback must not switch maintenance on or off.
            ]);
            $release->update([
                'status' => ReleaseStatus::RolledBack->value,
            ]);
            $previous->update([
                'status' => ReleaseStatus::Published->value,
            ]);
            AppReleaseEvent::query()->create([
                'app_release_id' => $release->id,
                'platform' => $platform,
                'action' => ReleaseEventAction::Rollback->value,
                'version' => $previous->version,
                'previous_version' => $release->version,
                'min_required_version' => $preview->restoredMin,
                'store_url' => $previous->store_url,
                'maintenance_mode' => $maintenance,
                'note' => 'Restored from '.$release->version,
            ]);

            return $release->refresh();
        });
    }

    private function previousRelease(AppRelease $release): ?AppRelease
    {
        return AppRelease::query()
            ->where('platform', $release->platform->value)
            ->whereNotNull('published_at')
            ->whereKeyNot($release->getKey())
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->first();
    }

    private function restoredMin(
        AppRelease $previous,
        AppVersion $row,
    ): string {
        $recorded = VersionNumber::normalise(
            $previous->min_required_version,
        );
        if ($recorded !== null) {
            return $recorded;
        }
        // Published before Phase 2: no minimum was recorded with it.
        // Clamp to the restored version so nobody is pushed past it.
        $current = VersionNumber::normalise($row->min_required_version);
        $target = VersionNumber::normalise($previous->version)
        ?? '0.0.0';
        if ($current === null) {
            return $target;
        }

        return version_compare($current, $target, '>')
        ? $target
        : $current;
    }
}
