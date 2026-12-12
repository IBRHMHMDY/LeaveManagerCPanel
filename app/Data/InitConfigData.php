<?php

// app/Data/InitConfigData.php
declare(strict_types=1);

namespace App\Data;

final readonly class InitConfigData
{
    public function __construct(
        public bool $isMaintenance,
        public bool $needsForceUpdate,
        public bool $needsOptionalUpdate,
        public ?string $maintenanceMessage,
        public ?string $releaseNotes,
        public ?string $storeUrl,
        public ?string $latestVersion,
        public ?string $minRequiredVersion,
    ) {}
}
