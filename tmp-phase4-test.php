<?php
use App\Enums\AppNotificationStatus;
use App\Enums\AppNotificationType;
use App\Jobs\SendFirebaseNotificationJob;
use App\Models\AppNotification;
$n = AppNotification::create([
'title' => 'TEST',
'body' => 'TEST',
'type' => AppNotificationType::Immediate,
'status' => AppNotificationStatus::Processing,
]);
$job = new SendFirebaseNotificationJob($n);
try {
$job->handle();
echo 'handle: no exception (unexpected without credentials)' . PHP_EOL;
} catch (Throwable $e) {
echo 'handle threw: ' . get_class($e) . PHP_EOL;
$job->failed($e);
}
echo 'status=' . $n->refresh()->status->value . PHP_EOL;
$n->delete();

