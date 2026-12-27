<?php

// app/Jobs/SendFirebaseNotificationJob.php
declare(strict_types=1);

namespace App\Jobs;

use App\Enums\AppNotificationStatus;
use App\Models\AppNotification;
use App\Support\NotificationAudience;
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
        $data = [
            'notification_id' => (string) $notification->id,
            'type' => $notification->type->value,
        ];
        if (NotificationAudience::isEveryone(
            $notification->target_os,
            $notification->target_app_version,
            $notification->target_version_below,
        )) {
            $this->sendToTopic($notification, $data);

            return;
        }
        $this->sendToSegment($notification, $data);
    }

    /**
     * The original behaviour: one message to the all_devices topic.
     *
     * @param  array<string, string>  $data
     */
    private function sendToTopic(
        AppNotification $notification,
        array $data
    ): void {
        $message = CloudMessage::withTarget(
            'topic',
            (string) config('mobile.topic')
        )
            ->withNotification(
                Notification::create($notification->title, $notification->body)
            )
            ->withData($data);
        app(Messaging::class)->send($message);
        $notification->update(['status' => AppNotificationStatus::Completed]);
    }

    /**
     * A chosen segment: send to the tokens of the matching devices.
     * FCM accepts at most 500 tokens per request.
     *
     * @param  array<string, string>  $data
     */
    private function sendToSegment(
        AppNotification $notification,
        array $data
    ): void {
        // The audience is resolved here, when the job runs, not when the
        // notification was created or scheduled.
        $tokens = NotificationAudience::tokens(
            $notification->target_os,
            $notification->target_app_version,
            $notification->target_version_below,
        );
        // Recorded before the first request: this is the authoritative
        // number for this send, whatever the preview said.
        $notification->update(['targeted_devices' => count($tokens)]);
        if ($tokens === []) {
            Log::warning('Segment matched no device, nothing was sent', [
                'notification_id' => $notification->id,
            ]);
            $notification->update(['status' => AppNotificationStatus::Failed]);

            return;
        }
        $messaging = app(Messaging::class);
        $sent = 0;
        $failed = 0;
        foreach (array_chunk($tokens, 500) as $chunk) {
            $message = CloudMessage::new()
                ->withNotification(
                    Notification::create(
                        $notification->title,
                        $notification->body
                    )
                )
                ->withData($data);
            $report = $messaging->sendMulticast($message, $chunk);
            $sent += $report->successes()->count();
            $failed += $report->failures()->count();
        }
        Log::info('Segment notification finished', [
            'notification_id' => $notification->id,
            'sent' => $sent,
            'failed' => $failed,
        ]);
        $notification->update([
            'status' => $sent > 0
            ? AppNotificationStatus::Completed
            : AppNotificationStatus::Failed,
        ]);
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
