<?php

// app/Data/ReleasePreflightData.php
declare(strict_types=1);

namespace App\Data;

final readonly class ReleasePreflightData
{
    /** @param list<string> $errors */
    public function __construct(
        public string $version,
        public string $policy,
        public ?string $publishedVersion,
        public ?string $effectiveMin,
        public int $devicesBelow,
        public int $devicesTotal,
        public bool $maintenanceOn,
        public array $errors,
    ) {}

    public function passes(): bool
    {
        return $this->errors === [];
    }
}
