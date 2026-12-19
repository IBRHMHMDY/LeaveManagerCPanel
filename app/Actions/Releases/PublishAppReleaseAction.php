<?php

// app/Actions/Releases/PublishAppReleaseAction.php
declare(strict_types=1);

namespace App\Actions\Releases;

use App\Data\ReleasePreflightData;
use App\Enums\ReleaseEventAction;
use App\Enums\ReleaseStatus;
use App\Models\AppRelease;
use App\Models\AppReleaseEvent;
use App\Models\AppVersion;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class PublishAppReleaseAction
{
    public function __construct(
        private readonly PublishPreflightAction $preflight,
    ) {}

    public function execute(
        AppRelease $release,
        bool $confirmedOnPlay,
    ): AppRelease {
        if ($release->status !== ReleaseStatus::Draft) {
            throw ValidationException::withMessages([
                'release' => 'This release is not a draft.',
            ]);
        }
        if (! $confirmedOnPlay) {
            throw ValidationException::withMessages([
                'release' => 'Tick the Google Play confirmation '
                .'before publishing.',
            ]);
        }

        return DB::transaction(function () use ($release): AppRelease {
            $platform = $release->platform->value;
            $row = AppVersion::query()
                ->where('platform', $platform)
                ->lockForUpdate()
                ->first();
            // checked again here, under the lock, not only in the modal
            $report = $this->preflight->inspect($release);
            if (! $report->passes()) {
                throw ValidationException::withMessages([
                    'release' => $report->errors[0],
                ]);
            }
            $previous = $row?->latest_version;
            $payload = [
                'latest_version' => $release->version,
                'release_notes' => $release->release_notes,
                'store_url' => $release->store_url,
                'min_required_version' => $report->effectiveMin
                ?? '0.0.0',
                'current_release_id' => $release->id,
            ];
            if ($row === null) {
                $payload['platform'] = $platform;
                AppVersion::query()->create($payload);
            } else {
                $row->update($payload);
            }
            AppRelease::query()
                ->where('platform', $platform)
                ->where('status', ReleaseStatus::Published->value)
                ->whereKeyNot($release->getKey())
                ->update([
                    'status' => ReleaseStatus::Superseded->value,
                ]);
            $release->update([
                'status' => ReleaseStatus::Published->value,
                'published_at' => now(),
                'min_required_version' => $report->effectiveMin,
            ]);
            $this->log($release, $report, $previous);

            return $release->refresh();
        });
    }

    private function log(
        AppRelease $release,
        ReleasePreflightData $report,
        ?string $previous,
    ): void {
        AppReleaseEvent::query()->create([
            'app_release_id' => $release->id,
            'platform' => $release->platform->value,
            'action' => ReleaseEventAction::Publish->value,
            'version' => $release->version,
            'previous_version' => $previous,
            'min_required_version' => $report->effectiveMin,
            'store_url' => $release->store_url,
            'maintenance_mode' => $report->maintenanceOn,
            'note' => $report->policy.' publish',
        ]);
    }
}
