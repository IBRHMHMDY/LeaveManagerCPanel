<?php
// app/Actions/Notifications/SendReleaseNotificationAction.php
declare(strict_types=1);
namespace App\Actions\Notifications;
use App\Enums\AppNotificationStatus;
use App\Enums\AppNotificationType;
use App\Models\AppNotification;
use App\Models\AppRelease;
use Illuminate\Validation\ValidationException;
final class SendReleaseNotificationAction
{
public const AUDIENCE_BELOW = 'below';
public const AUDIENCE_EXACT = 'exact';
public const AUDIENCE_EVERYONE = 'everyone';
public function __construct(
private readonly DispatchNotificationAction $dispatch,
) {}
/**
* @param array<string, mixed> $data
*/
public function execute(
AppRelease $release,
array $data,
bool $schedule,
): AppNotification {
$audience = (string) ($data['audience'] ?? self::AUDIENCE_BELOW);
if (! in_array($audience, [
self::AUDIENCE_BELOW,
self::AUDIENCE_EXACT,
self::AUDIENCE_EVERYONE,
], true)) {
throw ValidationException::withMessages([
'audience' => 'Choose who gets this notification.',
]);
}
$exact = trim((string) ($data['target_app_version'] ?? ''));
if ($audience === self::AUDIENCE_EXACT && $exact === '') {
throw ValidationException::withMessages([
'target_app_version' => 'Type the exact version.',
]);
}
$os = trim((string) ($data['target_os'] ?? ''));
$everyone = $audience === self::AUDIENCE_EVERYONE;
$notification = AppNotification::query()->create([
'release_id' => $release->getKey(),
'title' => (string) $data['title'],
'body' => (string) $data['body'],
'type' => $schedule
? AppNotificationType::Scheduled
: AppNotificationType::Immediate,
'status' => AppNotificationStatus::Pending,
'scheduled_at' => $schedule
? ($data['scheduled_at'] ?? null)
: null,
// A blank column means "no filter": every device.
'target_os' => $everyone || $os === '' ? null : $os,
'target_app_version' => $audience === self::AUDIENCE_EXACT
? $exact
: null,
'target_version_below' => $audience === self::AUDIENCE_BELOW
? $release->version
: null,
]);
if (! $schedule) {
// Same claim-and-queue path the Notifications screen uses,
// so a notification can never be sent twice.
$this->dispatch->execute($notification);
}
return $notification->refresh();
}
}