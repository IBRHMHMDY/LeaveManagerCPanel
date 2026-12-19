<?php

// app/Support/VersionNumber.php
declare(strict_types=1);

namespace App\Support;

final class VersionNumber
{
    public static function normalise(?string $version): ?string
    {
        if ($version === null) {
            return null;
        }
        $version = trim($version);
        if ($version === '') {
            return null;
        }

        // "v1.4.1" and "1.4.1+9" both compare as "1.4.1"
        return explode('+', ltrim($version, 'vV'))[0];
    }

    public static function below(?string $version, ?string $floor): bool
    {
        $left = self::normalise($version);
        $right = self::normalise($floor);
        if ($left === null || $right === null) {
            return false;
        }

        return version_compare($left, $right, '<');
    }
}
