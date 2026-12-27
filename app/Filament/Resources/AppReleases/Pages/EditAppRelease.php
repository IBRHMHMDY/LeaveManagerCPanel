<?php

// app/Filament/Resources/AppReleases/Pages/EditAppRelease.php

declare(strict_types=1);

namespace App\Filament\Resources\AppReleases\Pages;

use App\Filament\Resources\AppReleases\AppReleasesResource;
use App\Filament\Resources\AppReleases\RelationManager\ReleaseEventsRelationManager;
use Filament\Resources\Pages\EditRecord;

final class EditAppRelease extends EditRecord
{
    protected static string $resource = AppReleasesResource::class;

    public function getRelationManagers(): array
    {
        return [
            ReleaseEventsRelationManager::class,
        ];
    }
}
