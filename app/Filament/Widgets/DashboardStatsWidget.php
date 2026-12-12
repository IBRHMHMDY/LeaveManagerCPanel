<?php

// app/Filament/Widgets/DashboardStatsWidget.php
declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Enums\AppNotificationStatus;
use App\Models\AppNotification;
use App\Models\Device;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class DashboardStatsWidget extends BaseWidget
{
    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    protected function getStats(): array
    {
        $activeSince = now()->subDays(30);

        return [
            Stat::make('Devices', Device::query()->count())
                ->description('Registered devices')
                ->descriptionIcon('heroicon-m-device-phone-mobile')
                ->color('primary'),
            Stat::make(
                'Active devices (30 days)',
                Device::query()
                    ->where('last_active_at', '>=', $activeSince)
                    ->count()
            )
                ->description('Synced in the last 30 days')
                ->descriptionIcon('heroicon-m-arrow-path')
                ->color('info'),
            Stat::make(
                'Notifications sent',
                AppNotification::query()
                    ->where('status', AppNotificationStatus::Completed)
                    ->count()
            )
                ->description('Finished sends')
                ->descriptionIcon('heroicon-m-check-circle')
                ->color('success'),
            Stat::make(
                'Notifications failed',
                AppNotification::query()
                    ->where('status', AppNotificationStatus::Failed)
                    ->count()
            )
                ->description('Failed sends')
                ->descriptionIcon('heroicon-m-x-circle')
                ->color('danger'),
        ];
    }
}
