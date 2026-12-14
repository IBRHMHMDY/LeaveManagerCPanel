<?php
 
// app/Filament/Resources/AppVersions/Pages/EditAppRelease.php
 
declare(strict_types=1);
 
namespace App\Filament\Resources\AppVersions\Pages;
 
use App\Filament\Resources\AppVersions\AppReleaseResource;
use Filament\Resources\Pages\EditRecord;
 
final class EditAppRelease extends EditRecord
{
    protected static string $resource = AppReleaseResource::class;
}
