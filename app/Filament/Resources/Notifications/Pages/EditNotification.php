<?php

// app/Filament/Resources/Notifications/Pages/EditNotification.php
declare(strict_types=1);

namespace App\Filament\Resources\Notifications\Pages;

use App\Actions\Notifications\DispatchNotificationAction;
use App\Enums\AppNotificationType;
use App\Filament\Resources\Notifications\NotificationResource;
use Filament\Actions;
use Filament\Notifications\Notification as FilamentNotification;
use Filament\Resources\Pages\EditRecord;

final class EditNotification extends EditRecord
{
    protected static string $resource = NotificationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }

    protected function afterSave(): void
    {
        $record = $this->record->refresh();
        if ($record->type === AppNotificationType::Scheduled) {
            return;
        }
        if (app(DispatchNotificationAction::class)->execute($record)) {
            FilamentNotification::make()
                ->title('Notification queued for sending')
                ->success()
                ->send();
        }
    }
}
