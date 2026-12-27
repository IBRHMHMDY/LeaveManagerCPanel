<?php

// app/Support/NotificationAudience.php
declare(strict_types=1);

namespace App\Support;

use App\Models\Device;
use Illuminate\Database\Eloquent\Builder;

final class NotificationAudience
{
    /** A device counts as active when it synced this recently. */
    public const ACTIVE_DAYS = 30;

    /**
     * Devices that match an optional segment.
     * A blank value means "no filter on this column".
     * versionBelow: send only to versions lower than it.
     */
    public static function query(
        ?string $osType,
        ?string $appVersion,
        ?string $versionBelow = null
    ): Builder {
        $query = Device::query();
        $os = trim((string) $osType);
        if ($os !== '') {
            $query->where('os_type', $os);
        }
        $version = trim((string) $appVersion);
        if ($version !== '') {
            $query->where('app_version', $version);
        }
        $below = trim((string) $versionBelow);
        if ($below !== '') {
            // version_compare runs in PHP, not in SQL, so the list of
            // matching versions is worked out first and used as whereIn.
            $query->whereIn('app_version', self::belowVersions($osType, $below));
        }

        return $query;
    }

    /**
     * True when no segment was chosen: the all_devices topic is used.
     */
    public static function isEveryone(
        ?string $osType,
        ?string $appVersion,
        ?string $versionBelow = null
    ): bool {
        return trim((string) $osType) === ''
        && trim((string) $appVersion) === ''
        && trim((string) $versionBelow) === '';
    }

    /**
     * @return array<int, string>
     */
    public static function tokens(
        ?string $osType,
        ?string $appVersion,
        ?string $versionBelow = null
    ): array {
        return self::reachable(
            self::query($osType, $appVersion, $versionBelow)
        )
            ->orderBy('id')
            ->pluck('fcm_token')
            ->all();
    }

    /**
     * The raw app_version values in the table that are lower than the
     * floor. Null and empty versions are never lower: a device that
     * never synced a version is unknown, not old.
     *
     * @return array<int, string>
     */
    public static function belowVersions(
        ?string $osType,
        string $versionBelow
    ): array {
        $os = trim((string) $osType);
        $rows = Device::query()
            ->when(
                $os !== '',
                fn (Builder $query): Builder => $query->where('os_type', $os),
            )
            ->whereNotNull('app_version')
            ->where('app_version', '!=', '')
            ->distinct()
            ->pluck('app_version');
        $below = [];
        foreach ($rows as $raw) {
            $value = (string) $raw;
            if (VersionNumber::below($value, $versionBelow)) {
                $below[] = $value;
            }
        }

        return $below;
    }

    /**
     * A count for the preview. It is read from the devices table now,
     * and it is not a promise about the send.
     *
     * @return array{total: int, active: int, unknown: int}
     */
    public static function estimate(
        ?string $osType,
        ?string $appVersion,
        ?string $versionBelow = null
    ): array {
        $base = self::reachable(
            self::query($osType, $appVersion, $versionBelow)
        );
        $total = (clone $base)->count();
        $active = (clone $base)
            ->where(
                'last_active_at',
                '>=',
                now()->subDays(self::ACTIVE_DAYS),
            )
            ->count();
        $unknown = 0;
        if (trim((string) $versionBelow) !== '') {
            $unknown = self::reachable(self::query($osType, $appVersion))
                ->where(function (Builder $query): void {
                    $query->whereNull('app_version')
                        ->orWhere('app_version', '');
                })
                ->count();
        }

        return ['total' => $total, 'active' => $active, 'unknown' => $unknown];
    }

    private static function reachable(Builder $query): Builder
    {
        return $query->whereNotNull('fcm_token')
            ->where('fcm_token', '!=', '');
    }
}
