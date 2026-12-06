<?php

// app/Jobs/SendFirebaseNotificationJob.php
declare(strict_types=1);

namespace App\Jobs;

use App\Enums\AppNotificationStatus;
use App\Models\AppNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Kreait\Firebase\Contract\Messaging;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;
use Throwable;

class SendFirebaseNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 60;

    public bool $deleteWhenMissingModels = true;

    public function __construct(
        public readonly AppNotification $notification
    ) {}

    /**
     * Seconds to wait before each retry.
     *
     * @return array<int, int>
     */
    public function backoff(): array
    {
        return [60, 300];
    }

    public function handle(): void
    {
        $notification = $this->notification->refresh();
        // Already sent: never send twice.
        if ($notification->status === AppNotificationStatus::Completed) {
            return;
        }
        $message = CloudMessage::withTarget('topic', (string) config('mobile.topic'))
            ->withNotification(Notification::create($notification->title, $notification->body))
            ->withData([
                'notification_id' => (string) $notification->id,
                'type' => $notification->type->value,
            ]);
        // Any exception here is retried by the queue, then ends in failed().
        app(Messaging::class)->send($message);
        $notification->update(['status' => AppNotificationStatus::Completed]);
    }

    public function failed(?Throwable $exception): void
    {
        Log::error('Firebase notification failed after all retries', [
            'notification_id' => $this->notification->id,
            'error' => $exception?->getMessage(),
        ]);
        $this->notification->update(['status' => AppNotificationStatus::Failed]);
    }
}
