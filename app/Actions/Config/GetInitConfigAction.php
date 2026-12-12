<?php

// app/Actions/Config/GetInitConfigAction.php
declare(strict_types=1);

namespace App\Actions\Config;

use App\Data\InitConfigData;
use App\Enums\OsType;
use App\Models\AppVersion;

final readonly class GetInitConfigAction
{
    public function execute(OsType $osType, ?string $currentVersion): InitConfigData
    {
        $row = AppVersion::query()->where('platform', $osType->value)->first();
        if ($row === null) {
            // no row for this platform yet: no maintenance, no update
            return new InitConfigData(
                isMaintenance: false,
                needsForceUpdate: false,
                needsOptionalUpdate: false,
                maintenanceMessage: null,
                releaseNotes: null,
                storeUrl: null,
                latestVersion: null,
                minRequiredVersion: null,
            );
        }
        $current = $this->normalise($currentVersion);
        $latest = $this->normalise($row->latest_version);
        $min = $this->normalise($row->min_required_version);
        // if the app sent no version, ask for nothing (safer than locking by mistake)
        $belowMin = $current !== null && $min !== null && version_compare($current, $min, '<');
        $belowLatest = $current !== null && $latest !== null && version_compare($current, $latest,
            '<');

        return new InitConfigData(
            isMaintenance: (bool) $row->maintenance_mode,
            needsForceUpdate: $belowMin,
            needsOptionalUpdate: $belowLatest && ! $belowMin,
            maintenanceMessage: $row->maintenance_message,
            releaseNotes: $row->release_notes,
            storeUrl: $row->store_url,
            latestVersion: $row->latest_version,
            minRequiredVersion: $row->min_required_version,
        );
    }

    private function normalise(?string $version): ?string
    {
        if ($version === null) {
            return null;
        }
        $version = trim($version);
        if ($version === '') {
            return null;
        }

        // "v1.4.1" or "1.4.1+9" are compared as "1.4.1"
        return explode('+', ltrim($version, 'vV'))[0];
    }
}
