<?php

// app/Rules/VersionAbovePublished.php
declare(strict_types=1);

namespace App\Rules;

use App\Models\AppVersion;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

final class VersionAbovePublished implements ValidationRule
{
    public function __construct(private readonly ?string $platform) {}

    public function validate(
        string $attribute,
        mixed $value,
        Closure $fail,
    ): void {
        $value = (string) $value;
        if (preg_match('/^\d+(\.\d+){1,3}$/', $value) !== 1) {
            $fail('Version must look like 1.4.2, digits and dots.');

            return;
        }
        $published = AppVersion::query()
            ->where('platform', (string) $this->platform)
            ->value('latest_version');
        if ($published === null || $published === '') {
            return;
        }
        if (version_compare($value, (string) $published, '<=')) {
            $fail('Version must be higher than the published '
            .'version '.$published.'.');
        }
    }
}
