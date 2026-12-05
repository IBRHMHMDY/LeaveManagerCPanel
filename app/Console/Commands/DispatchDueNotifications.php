<?php

// app/Console/Commands/DispatchDueNotifications.php
declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\Notifications\DispatchNotificationAction;
use App\Enums\AppNotificationStatus;
use App\Enums\AppNotificationType;
use App\Models\AppNotification;
use Illuminate\Console\Command;

final class DispatchDueNotifications extends Command
{
    protected $signature = 'notifications:dispatch-due';

    protected $description = 'Dispatch scheduled notifications whose time has come';

    public function handle(DispatchNotificationAction $dispatch): int
    {
        $due = AppNotification::query()
            ->where('type', AppNotificationType::Scheduled->value)
            ->where('status', AppNotificationStatus::Pending->value)
            ->where('scheduled_at', '<=', now())
            ->orderBy('scheduled_at')
            ->limit(50)
            ->get();
        $count = 0;
        foreach ($due as $notification) {
            if ($dispatch->execute($notification)) {
                $count++;
            }
        }
        $this->info("Dispatched {$count} notification(s).");

        return self::SUCCESS;
    }
}
