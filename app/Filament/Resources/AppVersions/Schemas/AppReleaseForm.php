<?php
 
// app/Filament/Resources/AppVersions/Schemas/AppReleaseForm.php
 
declare(strict_types=1);
 
namespace App\Filament\Resources\AppVersions\Schemas;
 
use App\Enums\ReleaseUpdatePolicy;
use App\Rules\VersionAbovePublished;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
 
final class AppReleaseForm
{
    public static function schema(): array
    {
        return [
            Section::make('Release')
                ->schema([
                    Select::make('platform')
                        ->label('Platform')
                        ->options(['android' => 'Android'])
                        ->default('android')
                        ->required(),
                    TextInput::make('version')
                        ->label('Version')
                        ->placeholder('1.4.2')
                        ->required()
                        ->maxLength(20)
                        ->rules(fn (Get $get): array => [
                            new VersionAbovePublished($get('platform')),
                        ]),
                    TextInput::make('build_number')
                        ->label('Build number')
                        ->helperText('Play versionCode. For the record only.')
                        ->numeric()
                        ->minValue(1),
                    TextInput::make('store_url')
                        ->label('Store URL')
                        ->placeholder('https://play.google.com/store/apps/...')
                        ->required()
                        ->maxLength(255)
                        ->rules(['startsWith:https://play.google.com']),
                    Select::make('update_policy')
                        ->label('Update policy')
                        ->options([
                            ReleaseUpdatePolicy::Forced->value => 'Forced',
                            ReleaseUpdatePolicy::Optional->value => 'Optional',
                        ])
                        ->default(ReleaseUpdatePolicy::Optional->value)
                        ->required()
                        ->helperText('Forced moves the minimum to this version.'),
                ])
                ->columns(2),
            Section::make('Release notes (Arabic)')
                ->description('بتظهر في ديالوج التحديث جوه التطبيق')
                ->schema([
                    Textarea::make('release_notes')
                        ->label('ملاحظات الإصدار')
                        ->rows(5)
                        ->maxLength(1000)
                        ->columnSpanFull()
                        ->extraInputAttributes([
                            'dir' => 'rtl',
                            'lang' => 'ar',
                        ]),
                ]),
        ];
    }
}
