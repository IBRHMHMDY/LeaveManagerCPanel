<?php

// app/Actions/Releases/PublishPreflightAction.php
declare(strict_types=1);

namespace App\Actions\Releases;

use App\Data\ReleasePreflightData;
use App\Enums\ReleaseUpdatePolicy;
use App\Models\AppRelease;
use App\Models\AppVersion;
use App\Models\Device;
use App\Support\VersionNumber;

final class PublishPreflightAction
{
    public const PACKAGE = 'com.ibrahimhamdy.leavemanager';

    public function inspect(AppRelease $release): ReleasePreflightData
    {
        $platform = $release->platform->value;
        $row = AppVersion::query()
            ->where('platform', $platform)
            ->first();
        $published = $row?->latest_version;
        $errors = [];
        if ($published !== null && $published !== ''
        && version_compare($release->version, $published, '<=')) {
            $errors[] = 'Version '.$release->version
            .' must be higher than the published version '
            .$published.'.';
        }
        $min = $this->effectiveMin(
            $release,
            $row?->min_required_version,
        );
        if ($min !== null && $min !== ''
        && version_compare($min, $release->version, '>')) {
            $errors[] = 'Minimum required version '.$min
            .' is higher than this version '
            .$release->version
            .'. Lower it on App Versions, or publish as forced.';
        }
        $url = trim((string) $release->store_url);
        if ($url === '') {
            $errors[] = 'Store URL is empty.';
        } elseif (! str_contains($url, self::PACKAGE)) {
            $errors[] = 'Store URL must contain '.self::PACKAGE.'.';
        }
        [$below, $total] = $this->countDevices(
            $platform,
            $release->version,
        );

        return new ReleasePreflightData(
            version: $release->version,
            policy: $release->update_policy->getLabel(),
            publishedVersion: $published,
            effectiveMin: $min,
            devicesBelow: $below,
            devicesTotal: $total,
            maintenanceOn: (bool) ($row?->maintenance_mode ?? false),
            errors: $errors,
        );
    }

    private function effectiveMin(
        AppRelease $release,
        ?string $current,
    ): ?string {
        $forced = $release->update_policy
        === ReleaseUpdatePolicy::Forced;
        if ($forced && ($current === null || $current === ''
        || version_compare($release->version, $current, '>'))) {
            return $release->version;
        }

        return $current;
    }

    /** @return array{0: int, 1: int} */
    private function countDevices(
        string $platform,
        string $version,
    ): array {
        $rows = Device::query()
            ->where('os_type', $platform)
            ->whereNotNull('app_version')
            ->where('app_version', '!=', '')
            ->selectRaw('app_version, count(*) as total')
            ->groupBy('app_version')
            ->pluck('total', 'app_version');
        $below = 0;
        $total = 0;
        foreach ($rows as $deviceVersion => $count) {
            $count = (int) $count;
            $total += $count;
            $isBelow = VersionNumber::below(
                (string) $deviceVersion,
                $version,
            );
            if ($isBelow) {
                $below += $count;
            }
        }

        return [$below, $total];
    }
}
