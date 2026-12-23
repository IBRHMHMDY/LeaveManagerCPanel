<?php
 
// app/Filament/Resources/AppReleases/AppReleasesResource.php
 
declare(strict_types=1);
 
namespace App\Filament\Resources\AppReleases;
 
use App\Filament\Resources\AppReleases\Pages\CreateAppRelease;
use App\Filament\Resources\AppReleases\Pages\EditAppRelease;
use App\Filament\Resources\AppReleases\Schemas\AppReleaseForm;
use App\Filament\Resources\AppReleases\Tables\AppReleaseTable;
use App\Models\AppRelease;
use BackedEnum;
use Filament\Resources\Pages\ListRecords;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use UnitEnum;
 
final class AppReleasesResource extends Resource
{
    protected static ?string $model = AppRelease::class;
 
    protected static ?string $slug = 'releases';
 
    protected static ?string $navigationLabel = 'Releases';
 
    protected static ?string $modelLabel = 'Release';
 
    protected static ?string $pluralModelLabel = 'Releases';
 
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-list-bullet';
 
    protected static string|UnitEnum|null $navigationGroup = 'System Management';
 
    protected static ?int $navigationSort = 2;
 
    public static function form(Schema $form): Schema
    {
        return $form->schema(AppReleaseForm::schema());
    }
 
    public static function table(Table $table): Table
    {
        return AppReleaseTable::make($table);
    }
 
    public static function getPages(): array
    {
        return [
            'index' => ListAppReleases::route('/'),
            'create' => CreateAppRelease::route('/create'),
            'edit' => EditAppRelease::route('/{record}/edit'),
        ];
    }
}
 
final class ListAppReleases extends ListRecords
{
    protected static string $resource = AppReleasesResource::class;
}
