<?php

// app/Support/NotificationAudience.php
declare(strict_types=1);

namespace App\Support;

use App\Models\Device;
use Illuminate\Database\Eloquent\Builder;

final class NotificationAudience
{
    /**
     * Devices that match an optional segment.
     * A blank value means "no filter on this column".
     */
    public static function query(
        ?string $osType,
        ?string $appVersion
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

        return $query;
    }

    /**
     * True when no segment was chosen: the all_devices topic is used.
     */
    public static function isEveryone(
        ?string $osType,
        ?string $appVersion
    ): bool {
        return trim((string) $osType) === ''
        && trim((string) $appVersion) === '';
    }

    /**
     * @return array<int, string>
     */
    public static function tokens(
        ?string $osType,
        ?string $appVersion
    ): array {
        return self::query($osType, $appVersion)
            ->whereNotNull('fcm_token')
            ->where('fcm_token', '!=', '')
            ->orderBy('id')
            ->pluck('fcm_token')
            ->all();
    }
}
