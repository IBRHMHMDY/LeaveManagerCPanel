<?php
 
// app/Filament/Resources/AppVersions/Tables/AppReleaseTable.php
 
declare(strict_types=1);
 
namespace App\Filament\Resources\AppVersions\Tables;
 
use App\Actions\Releases\PublishAppReleaseAction;
use App\Enums\ReleaseStatus;
use App\Models\AppRelease;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification as FilamentNotification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Validation\ValidationException;
 
final class AppReleaseTable
{
    public static function make(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('platform')
                    ->label('Platform')
                    ->badge(),
                TextColumn::make('version')
                    ->label('Version')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('build_number')
                    ->label('Build')
                    ->placeholder('—'),
                TextColumn::make('update_policy')
                    ->label('Policy')
                    ->badge(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge(),
                TextColumn::make('store_url')
                    ->label('Store URL')
                    ->limit(35)
                    ->url(fn (AppRelease $record): ?string => $record->store_url)
                    ->openUrlInNewTab(),
                TextColumn::make('release_notes')
                    ->label('Notes')
                    ->limit(40)
                    ->toggleable(),
                TextColumn::make('published_at')
                    ->label('Published')
                    ->dateTime('d M Y, h:i A')
                    ->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('platform')
                    ->label('Platform')
                    ->options(['android' => 'Android']),
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        ReleaseStatus::Draft->value => 'Draft',
                        ReleaseStatus::Published->value => 'Published',
                        ReleaseStatus::Superseded->value => 'Superseded',
                        ReleaseStatus::RolledBack->value => 'Rolled back',
                    ]),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordActions([
                EditAction::make()
                    ->visible(fn (AppRelease $record): bool => $record->status === ReleaseStatus::Draft),
                Action::make('publish')
                    ->label('Publish')
                    ->icon('heroicon-o-rocket-launch')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Publish this release?')
                    ->modalDescription('init-config starts returning it right away.')
                    ->visible(fn (AppRelease $record): bool => $record->status === ReleaseStatus::Draft)
                    ->action(function (AppRelease $record): void {
                        try {
                            app(PublishAppReleaseAction::class)->execute($record);
                            FilamentNotification::make()
                                ->title('Release published')
                                ->success()
                                ->send();
                        } catch (ValidationException $exception) {
                            FilamentNotification::make()
                                ->title($exception->validator->errors()->first())
                                ->danger()
                                ->send();
                        }
                    }),
            ])
            ->paginated([10, 25, 50]);
    }
}
