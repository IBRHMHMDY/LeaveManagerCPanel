<?php

// app/Filament/Resources/Notifications/Schemas/NotificationForm.php
declare(strict_types=1);

namespace App\Filament\Resources\Notifications\Schemas;

use App\Enums\AppNotificationStatus;
use App\Enums\AppNotificationType;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;

final class NotificationForm
{
    public static function schema(): array
    {
        return [
            Section::make('Broadcast Message')
                ->schema([
                    TextInput::make('title')
                        ->label('Notification Title')
                        ->required()
                        ->maxLength(255)
                        ->columnSpanFull(),
                    Textarea::make('body')
                        ->label('Notification Body')
                        ->required()
                        ->rows(3)
                        ->columnSpanFull(),
                    Select::make('type')
                        ->label('Send Type')
                        ->options([
                            AppNotificationType::Immediate->value => 'Send Instantly',
                            AppNotificationType::Scheduled->value => 'Schedule for Later',
                            AppNotificationType::UpdateAlert->value => 'Update Alert',
                        ])
                        ->required()
                        ->live(),
                    Select::make('status')
                        ->label('Status')
                        ->options([
                            AppNotificationStatus::Pending->value => 'Pending',
                            AppNotificationStatus::Processing->value => 'Processing',
                            AppNotificationStatus::Completed->value => 'Completed',
                            AppNotificationStatus::Failed->value => 'Failed',
                        ])
                        ->default(AppNotificationStatus::Pending->value)
                        ->disabled()
                        ->dehydrated(false),
                    DateTimePicker::make('scheduled_at')
                        ->label('Schedule Date & Time')
                        ->required(
                            fn (Get $get): bool => $get('type')
                            === AppNotificationType::Scheduled->value
                        )
                        ->visible(
                            fn (Get $get): bool => $get('type')
                            === AppNotificationType::Scheduled->value
                        )
                        ->minDate(
                            fn (string $operation) => $operation === 'create'
                            ? now()
                            : null
                        )
                        ->native(false),
                ])
                ->columns(2),
            Section::make('Targeting (optional)')
                ->description(
                    'Leave both empty to send to every device, as before.'
                )
                ->schema([
                    Select::make('target_os')
                        ->label('Target OS')
                        ->options([
                            'android' => 'Android only',
                            'ios' => 'iOS only',
                        ])
                        ->placeholder('All devices'),
                    TextInput::make('target_app_version')
                        ->label('Target app version')
                        ->placeholder('All versions')
                        ->helperText('Exact match, for example 1.4.1')
                        ->maxLength(20),
                ])
                ->columns(2),
        ];
    }
}
