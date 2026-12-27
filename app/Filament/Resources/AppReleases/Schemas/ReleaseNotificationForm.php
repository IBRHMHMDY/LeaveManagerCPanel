<?php

// app/Filament/Resources/AppReleases/Schemas/ReleaseNotificationForm.php
declare(strict_types=1);

namespace App\Filament\Resources\AppReleases\Schemas;

use App\Actions\Notifications\SendReleaseNotificationAction;
use App\Models\AppRelease;
use App\Support\ReleaseNotificationPreview;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\HtmlString;

final class ReleaseNotificationForm
{
    public static function schema(bool $schedule): array
    {
        return [
            Section::make('Message')
                ->schema([
                    TextInput::make('title')
                        ->label('Notification title')
                        ->default('تحديث جديد متاح')
                        ->required()
                        ->maxLength(40)
                        ->helperText('Up to 40 characters. Arabic is fine.')
                        ->extraInputAttributes(['dir' => 'auto'])
                        ->columnSpanFull(),
                    Textarea::make('body')
                        ->label('Notification body')
                        ->default(
                            fn (AppRelease $record): string => mb_substr(
                                (string) $record->release_notes,
                                0,
                                120,
                            )
                        )
                        ->required()
                        ->rows(3)
                        ->maxLength(120)
                        ->helperText('Up to 120 characters. Arabic is fine.')
                        ->extraInputAttributes(['dir' => 'auto'])
                        ->columnSpanFull(),
                    Placeholder::make('message_preview')
                        ->hiddenLabel()
                        ->columnSpanFull()
                        ->content(
                            fn (Get $get): HtmlString => ReleaseNotificationPreview::message(
                                (string) $get('title'),
                                (string) $get('body'),
                            )
                        ),
                ]),
            Section::make('Audience')
                ->description(
                    'The audience is worked out again when the '
                    .'notification is sent.'
                )
                ->schema([
                    Select::make('audience')
                        ->label('Who gets it')
                        ->options([
                            SendReleaseNotificationAction::AUDIENCE_BELOW => 'Devices on a version older than this release',
                            SendReleaseNotificationAction::AUDIENCE_EXACT => 'Devices on one exact version',
                            SendReleaseNotificationAction::AUDIENCE_EVERYONE => 'Every device (all_devices topic)',
                        ])
                        ->default(SendReleaseNotificationAction::AUDIENCE_BELOW)
                        ->required()
                        ->live(),
                    Select::make('target_os')
                        ->label('Platform')
                        ->options([
                            'android' => 'Android only',
                            'ios' => 'iOS only',
                        ])
                        ->placeholder('Any platform')
                        ->visible(
                            fn (Get $get): bool => $get('audience')
                            !== SendReleaseNotificationAction::AUDIENCE_EVERYONE
                        ),
                    TextInput::make('target_app_version')
                        ->label('Exact version')
                        ->placeholder('1.4.0')
                        ->maxLength(20)
                        ->required(
                            fn (Get $get): bool => $get('audience')
                            === SendReleaseNotificationAction::AUDIENCE_EXACT
                        )
                        ->visible(
                            fn (Get $get): bool => $get('audience')
                            === SendReleaseNotificationAction::AUDIENCE_EXACT
                        )
                        ->live()
                        ->helperText('Exact match. 0.0.0 matches nothing, on purpose.'),
                    Placeholder::make('audience_preview')
                        ->hiddenLabel()
                        ->columnSpanFull()
                        ->content(
                            fn (Get $get, AppRelease $record): HtmlString => ReleaseNotificationPreview::audience(
                                (string) $get('audience'),
                                (string) $record->version,
                                $get('target_os'),
                                $get('target_app_version'),
                            )
                        ),
                ])
                ->columns(2),
            Section::make($schedule ? 'When' : 'Confirm')
                ->schema([
                    DateTimePicker::make('scheduled_at')
                        ->label('Send at')
                        ->required($schedule)
                        ->visible($schedule)
                        ->minDate(
                            fn (): string => now()->addMinute()->format('Y-m-d H:i')
                        )
                        ->seconds(false)
                        ->native(false),
                    Checkbox::make('confirm_real_send')
                        ->label(
                            'I understand this reaches real devices and '
                            .'cannot be taken back.'
                        )
                        ->accepted()
                        ->required()
                        ->validationMessages([
                            'accepted' => 'Tick the confirmation first.',
                        ])
                        ->columnSpanFull(),
                ]),
        ];
    }
}
