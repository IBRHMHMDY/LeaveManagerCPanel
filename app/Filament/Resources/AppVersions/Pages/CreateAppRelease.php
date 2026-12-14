<?php
 
// app/Filament/Resources/AppVersions/Pages/CreateAppRelease.php
 
declare(strict_types=1);
 
namespace App\Filament\Resources\AppVersions\Pages;
 
use App\Filament\Resources\AppVersions\AppReleaseResource;
use Filament\Resources\Pages\CreateRecord;
 
final class CreateAppRelease extends CreateRecord
{
    protected static string $resource = AppReleaseResource::class;
}


