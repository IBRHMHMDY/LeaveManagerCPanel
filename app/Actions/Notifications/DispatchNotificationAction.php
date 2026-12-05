<?php

// app/Actions/Notifications/DispatchNotificationAction.php
declare(strict_types=1);

namespace App\Actions\Notifications;

use App\Enums\AppNotificationStatus;
use App\Jobs\SendFirebaseNotificationJob;
use App\Models\AppNotification;

final class DispatchNotificationAction
{
    /**
     * Claim a pending notification and queue it for sending.
     * Returns false if it was not pending (already claimed or sent).
     */
    public function execute(AppNotification $notification): bool
    {
        $claimed = AppNotification::query()
            ->whereKey($notification->getKey())
            ->where('status', AppNotificationStatus::Pending->value)
            ->update(['status' => AppNotificationStatus::Processing->value]);
        if ($claimed === 0) {
            return false;
        }
        SendFirebaseNotificationJob::dispatch($notification->refresh());

        return true;
    }
}
