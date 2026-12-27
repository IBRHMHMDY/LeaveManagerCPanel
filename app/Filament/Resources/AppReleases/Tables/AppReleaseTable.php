<?php

// app/Filament/Resources/AppReleases/Tables/AppReleaseTable.php
declare(strict_types=1);

namespace App\Filament\Resources\AppReleases\Tables;

use App\Actions\Notifications\SendReleaseNotificationAction;
use App\Actions\Releases\PublishAppReleaseAction;
use App\Actions\Releases\PublishPreflightAction;
use App\Actions\Releases\RollbackAppReleaseAction;
use App\Enums\ReleaseStatus;
use App\Models\AppRelease;
use App\Support\ReleaseSummaryHtml;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Placeholder;
use Filament\Notifications\Notification as FilamentNotification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\ValidationException;
use App\Filament\Resources\AppReleases\Schemas\ReleaseNotificationForm;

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
                    ->placeholder('-'),
                TextColumn::make('update_policy')
                    ->label('Policy')
                    ->badge(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge(),
                TextColumn::make('min_required_version')
                    ->label('Min')
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('store_url')
                    ->label('Store URL')
                    ->limit(35)
                    ->url(fn (AppRelease $record): ?string => $record->store_url)
                    ->openUrlInNewTab(),
                TextColumn::make('published_at')
                    ->label('Published')
                    ->dateTime('d M Y, h:i A')
                    ->placeholder('-'),
                TextColumn::make('latestNotification.status')
                    ->label('Notify')
                    ->badge()
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('latestNotification.targeted_devices')
                    ->label('Sent to')
                    ->placeholder('-')
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('platform')
                    ->label('Platform')
                    ->options(['android' => 'Android']),
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(self::statusOptions()),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordActions([
                EditAction::make()
                    ->visible(fn (AppRelease $record): bool => $record->status === ReleaseStatus::Draft),
                self::publishAction(),
                self::notifyGroup(),
                self::rollbackAction(),
            ])
            ->paginated([10, 25, 50]);
    }

    /** @return array<string, string> */
    private static function statusOptions(): array
    {
        $options = [];
        foreach (ReleaseStatus::cases() as $case) {
            $options[$case->value] = $case->getLabel();
        }

        return $options;
    }

    private static function notifyGroup(): ActionGroup
    {
        return ActionGroup::make([
            self::notifyAction(),
            self::scheduleNotifyAction(),
        ])
            ->label('Notify')
            ->icon('heroicon-o-bell-alert')
            ->color('warning');
    }

    private static function notifyAction(): Action
    {
        return Action::make('notifyNow')
            ->label('Send now')
            ->icon('heroicon-o-paper-airplane')
            ->modalHeading(
                fn (AppRelease $record): string => 'Send a notification from release '
                .$record->version
            )
            ->modalSubmitActionLabel('Send now')
            ->schema(ReleaseNotificationForm::schema(false))
            ->action(function (array $data, AppRelease $record): void {
                try {
                    $notification = app(SendReleaseNotificationAction::class)
                        ->execute($record, $data, false);
                    FilamentNotification::make()
                        ->title('Notification queued for sending')
                        ->body('Status: '.$notification->status->value)
                        ->success()
                        ->send();
                } catch (ValidationException $exception) {
                    FilamentNotification::make()
                        ->title($exception->validator->errors()->first())
                        ->danger()
                        ->send();
                }
            });
    }

    private static function scheduleNotifyAction(): Action
    {
        return Action::make('notifySchedule')
            ->label('Schedule')
            ->icon('heroicon-o-clock')
            ->modalHeading(
                fn (AppRelease $record): string => 'Schedule a notification from release '
                .$record->version
            )
            ->modalSubmitActionLabel('Schedule')
            ->schema(ReleaseNotificationForm::schema(true))
            ->action(function (array $data, AppRelease $record): void {
                try {
                    app(SendReleaseNotificationAction::class)
                        ->execute($record, $data, true);
                    FilamentNotification::make()
                        ->title('Notification scheduled')
                        ->success()
                        ->send();
                } catch (ValidationException $exception) {
                    FilamentNotification::make()
                        ->title($exception->validator->errors()->first())
                        ->danger()
                        ->send();
                }
            });
    }

    private static function publishAction(): Action
    {
        return Action::make('publish')
            ->label('Publish')
            ->icon('heroicon-o-rocket-launch')
            ->color('success')
            ->visible(fn (AppRelease $record): bool => $record->status === ReleaseStatus::Draft)
            ->modalHeading(fn (AppRelease $record): string => 'Publish version '.$record->version.'?')
            ->modalSubmitActionLabel('Publish now')
            ->schema([
                Placeholder::make('summary')
                    ->hiddenLabel()
                    ->content(fn (AppRelease $record): HtmlString => new HtmlString(
                        ReleaseSummaryHtml::publish(
                            app(PublishPreflightAction::class)
                                ->inspect($record)
                        )
                    )),
                Checkbox::make('confirm_on_play')
                    ->label('I confirm this version is available on '
                    .'Google Play')
                    ->accepted()
                    ->required()
                    ->validationMessages([
                        'accepted' => 'Tick the confirmation before '
                        .'publishing.',
                    ]),
            ])
            ->action(function (array $data, AppRelease $record): void {
                try {
                    app(PublishAppReleaseAction::class)->execute(
                        $record,
                        (bool) ($data['confirm_on_play'] ?? false),
                    );
                    FilamentNotification::make()
                        ->title('Release published')
                        ->success()
                        ->send();
                } catch (ValidationException $exception) {
                    $error = $exception->validator->errors()->first();
                    FilamentNotification::make()
                        ->title($error)
                        ->danger()
                        ->send();
                }
            });
    }

    private static function rollbackAction(): Action
    {
        return Action::make('rollback')
            ->label('Roll back')
            ->icon('heroicon-o-arrow-uturn-left')
            ->color('danger')
            ->visible(fn (AppRelease $record): bool => $record->status === ReleaseStatus::Published)
            ->modalHeading('Roll back this release?')
            ->modalSubmitActionLabel('Roll back')
            ->schema([
                Placeholder::make('preview')
                    ->hiddenLabel()
                    ->content(fn (AppRelease $record): HtmlString => ReleaseSummaryHtml::rollback(
                        app(RollbackAppReleaseAction::class)
                            ->preview($record)
                    )),
                Checkbox::make('confirm_rollback')
                    ->label('I understand this restores the flags, '
                    .'not the app')
                    ->accepted()
                    ->required(),
            ])
            ->action(function (array $data, AppRelease $record): void {
                if (! ($data['confirm_rollback'] ?? false)) {
                    return;
                }
                try {
                    app(RollbackAppReleaseAction::class)
                        ->execute($record);
                    FilamentNotification::make()
                        ->title('Release rolled back')
                        ->success()
                        ->send();
                } catch (ValidationException $exception) {
                    $error = $exception->validator->errors()->first();
                    FilamentNotification::make()
                        ->title($error)
                        ->danger()
                        ->send();
                }
            });
    }
}
