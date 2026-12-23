<?php

// app/Jobs/HolidayAlertJob.php
declare(strict_types=1);

namespace App\Jobs;

use App\Enums\AppNotificationStatus;
use App\Enums\AppNotificationType;
use App\Models\AppNotification;
use App\Models\Holiday;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;

final class HolidayAlertJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(): void
    {
        $tomorrow = Carbon::now('Africa/Cairo')->addDay()->toDateString();
        // 1. Does a holiday start tomorrow?
        $holiday = Holiday::query()
            ->whereDate('start_date', $tomorrow)
            ->first();
        if (! $holiday) {
            return; // No holiday starting tomorrow, do nothing.
        }
        // 2. Create the notification record
        $notification = AppNotification::query()->create([
            'title' => 'تنبيه بالعطله القادمه',
            'body' => "بكرة إجازة بمناسبة [{$holiday->name}]. \n قرر ماذا ستفعل فى هذا اليوم؟!",
            'type' => AppNotificationType::Immediate,
            'status' => AppNotificationStatus::Pending,
            'scheduled_at' => now(),
        ]);
        // 3. Dispatch the actual sending job
        SendFirebaseNotificationJob::dispatch($notification);
    }
}
