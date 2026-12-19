<?php

// app/Data/RollbackPreviewData.php
declare(strict_types=1);

namespace App\Data;

final readonly class RollbackPreviewData
{
    public function __construct(
        public string $fromVersion,
        public ?string $toVersion,
        public ?string $restoredMin,
        public bool $maintenanceOn,
        public bool $minWasRecorded,
        public ?string $blockedReason,
    ) {}

    public function allowed(): bool
    {
        return $this->blockedReason === null;
    }
}
