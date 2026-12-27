<?php

// app/Filament/Resources/AppReleases/Pages/ListAppReleases.php
declare(strict_types=1);

namespace App\Filament\Resources\AppReleases\Pages;

use App\Filament\Resources\AppReleases\AppReleasesResource;
use Filament\Resources\Pages\ListRecords;

final class ListAppReleases extends ListRecords
{
    protected static string $resource = AppReleasesResource::class;
}
