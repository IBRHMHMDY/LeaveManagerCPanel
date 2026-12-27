<?php

// app/Filament/Resources/Notifications/Pages/CreateNotification.php
declare(strict_types=1);

namespace App\Filament\Resources\Notifications\Pages;

use App\Actions\Notifications\DispatchNotificationAction;
use App\Enums\AppNotificationType;
use App\Filament\Resources\Notifications\NotificationResource;
use Filament\Notifications\Notification as FilamentNotification;
use Filament\Resources\Pages\CreateRecord;

final class CreateNotification extends CreateRecord
{
    protected static string $resource = NotificationResource::class;

    protected function afterCreate(): void
    {
        $record = $this->record->refresh();
        if ($record->type === AppNotificationType::Scheduled) {
            FilamentNotification::make()
                ->title('Notification scheduled')
                ->success()
                ->send();

            return;
        }
        $queued = app(DispatchNotificationAction::class)->execute($record);
        FilamentNotification::make()
            ->title($queued
                ? 'Notification queued for sending'
                : 'Notification was not queued')
            ->color($queued ? 'success' : 'warning')
            ->send();
    }
}
