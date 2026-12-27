<?php

// app/Filament/Resources/Notifications/Tables/NotificationTable.php
declare(strict_types=1);

namespace App\Filament\Resources\Notifications\Tables;

use App\Actions\Notifications\DispatchNotificationAction;
use App\Enums\AppNotificationStatus;
use App\Enums\AppNotificationType;
use App\Models\AppNotification;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification as FilamentNotification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

final class NotificationTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->label('Title')
                    ->searchable()
                    ->limit(30),
                TextColumn::make('type')
                    ->label('Type')
                    ->badge()
                    ->color(fn (AppNotificationType $state): string => match ($state) {
                        AppNotificationType::Immediate => 'success',
                        AppNotificationType::Scheduled => 'warning',
                        AppNotificationType::UpdateAlert => 'info',
                    }),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (AppNotificationStatus $state): string => match ($state) {
                        AppNotificationStatus::Pending => 'gray',
                        AppNotificationStatus::Processing => 'info',
                        AppNotificationStatus::Completed => 'success',
                        AppNotificationStatus::Failed => 'danger',
                    }),
                TextColumn::make('target_os')
                    ->label('Target OS')
                    ->placeholder('All')
                    ->toggleable(),
                TextColumn::make('target_app_version')
                    ->label('Target version')
                    ->placeholder('All')
                    ->toggleable(),
                TextColumn::make('target_version_below')
                    ->label('Older than')
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('release.version')
                    ->label('From release')
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('targeted_devices')
                    ->label('Sent to')
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('scheduled_at')
                    ->label('Scheduled For')
                    ->dateTime('d M Y, h:i A')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordActions([
                ViewAction::make(),
                EditAction::make()
                    ->visible(fn (AppNotification $record): bool => $record->status ===
                    AppNotificationStatus::Pending),
                Action::make('sendNow')
                    ->label('Send now')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalHeading('Send this notification now?')
                    ->modalDescription(
                        'It goes to every device, or to the segment you set.'
                    )
                    ->visible(fn (AppNotification $record): bool => in_array(
                        $record->status,
                        [AppNotificationStatus::Pending, AppNotificationStatus::Failed],
                        true,
                    ))
                    ->action(function (AppNotification $record): void {
                        if ($record->status === AppNotificationStatus::Failed) {
                            $record->update(['status' => AppNotificationStatus::Pending]);
                        }
                        $queued = app(DispatchNotificationAction::class)->execute($record->refresh());
                        FilamentNotification::make()
                            ->title($queued ? 'Notification queued for sending' : 'Notification was not queued')
                            ->color($queued ? 'success' : 'warning')
                            ->send();
                    }), ]);
    }
}
