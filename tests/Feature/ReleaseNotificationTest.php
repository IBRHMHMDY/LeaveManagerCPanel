<?php

namespace Tests\Feature;

use App\Actions\Notifications\SendReleaseNotificationAction;
use App\Enums\AppNotificationStatus;
use App\Enums\AppNotificationType;
use App\Jobs\SendFirebaseNotificationJob;
use App\Models\AppRelease;
use App\Models\Device;
use App\Support\NotificationAudience;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ReleaseNotificationTest extends TestCase
{
    use RefreshDatabase;

    private function release(string $version = '1.4.2'): AppRelease
    {
        return AppRelease::query()->create([
            'platform' => 'android',
            'version' => $version,
            'build_number' => 9,
            'store_url' => 'https://play.google.com/store/apps/details?id=com.ibrahimhamdy.leavemanager',
            'release_notes' => 'الإصدار ملاحظات',
            'update_policy' => 'optional',
            'status' => 'draft',
        ]);
    }

    /**
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    private function payload(string $audience, array $extra = []): array
    {
        return array_merge([
            'title' => 'تحديث جديد',
            'body' => 'النسخه 1.4.2 متاحه الآن',
            'audience' => $audience,
            'target_os' => null,
            'target_app_version' => null,
            'scheduled_at' => null,
        ], $extra);
    }

    public function test_a_send_now_creates_one_queued_notification(): void
    {
        Queue::fake();
        $release = $this->release();
        $notification = app(SendReleaseNotificationAction::class)
            ->execute(
                $release,
                $this->payload(SendReleaseNotificationAction::AUDIENCE_BELOW),
                false,
            );
        $this->assertSame($release->id, $notification->release_id);
        $this->assertSame(AppNotificationType::Immediate, $notification->type);
        $this->assertSame(AppNotificationStatus::Processing, $notification->status);
        $this->assertSame('1.4.2', $notification->target_version_below);
        $this->assertNull($notification->target_os);
        $this->assertNull($notification->scheduled_at);
        Queue::assertPushed(SendFirebaseNotificationJob::class, 1);
    }

    public function test_a_scheduled_send_stores_the_rule_not_a_list(): void
    {
        Queue::fake();
        $notification = app(SendReleaseNotificationAction::class)->execute(
            $this->release(),
            $this->payload(SendReleaseNotificationAction::AUDIENCE_BELOW, [
                'scheduled_at' => now()->addMinutes(10)->format('Y-m-d H:i:s'),
            ]),
            true,
        );
        $this->assertSame(AppNotificationType::Scheduled, $notification->type);
        $this->assertSame(AppNotificationStatus::Pending, $notification->status);
        $this->assertNull($notification->targeted_devices);
        Queue::assertNothingPushed();
    }

    public function test_running_the_dispatch_command_twice_sends_once(): void
    {
        Queue::fake();
        app(SendReleaseNotificationAction::class)->execute(
            $this->release(),
            $this->payload(SendReleaseNotificationAction::AUDIENCE_BELOW, [
                'scheduled_at' => now()->subMinute()->format('Y-m-d H:i:s'),
            ]),
            true,
        );
        $this->artisan('notifications:dispatch-due')->assertSuccessful();
        $this->artisan('notifications:dispatch-due')->assertSuccessful();
        Queue::assertPushed(SendFirebaseNotificationJob::class, 1);
    }

    public function test_a_device_that_syncs_after_scheduling_is_included(): void
    {
        Queue::fake();
        app(SendReleaseNotificationAction::class)->execute(
            $this->release(),
            $this->payload(SendReleaseNotificationAction::AUDIENCE_BELOW, [
                'scheduled_at' => now()->subMinute()->format('Y-m-d H:i:s'),
            ]),
            true,
        );
        $this->assertSame(
            0,
            NotificationAudience::estimate(null, null, '1.4.2')['total'],
        );
        Device::query()->create([
            'remote_id' => 'late-device',
            'fcm_token' => 'late-token',
            'os_type' => 'android',
            'app_version' => '1.4.1',
            'last_active_at' => now(),
        ]);
        $this->artisan('notifications:dispatch-due')->assertSuccessful();
        // the row holds the rule, so a device that arrived later is in
        $this->assertSame(
            ['late-token'],
            NotificationAudience::tokens(null, null, '1.4.2'),
        );
    }

    public function test_an_exact_version_is_stored_as_an_exact_match(): void
    {
        Queue::fake();
        $notification = app(SendReleaseNotificationAction::class)->execute(
            $this->release(),
            $this->payload(SendReleaseNotificationAction::AUDIENCE_EXACT, [
                'target_os' => 'android',
                'target_app_version' => '0.0.0',
            ]),
            false,
        );
        $this->assertSame('0.0.0', $notification->target_app_version);
        $this->assertNull($notification->target_version_below);
        $this->assertSame('android', $notification->target_os);
    }

    public function test_every_device_stores_no_segment_at_all(): void
    {
        Queue::fake();
        $notification = app(SendReleaseNotificationAction::class)->execute(
            $this->release(),
            $this->payload(SendReleaseNotificationAction::AUDIENCE_EVERYONE, [
                'target_os' => 'android',
            ]),
            false,
        );
        $this->assertNull($notification->target_os);
        $this->assertNull($notification->target_app_version);
        $this->assertNull($notification->target_version_below);
        $this->assertTrue(NotificationAudience::isEveryone(
            $notification->target_os,
            $notification->target_app_version,
            $notification->target_version_below,
        ));
    }

    public function test_an_exact_audience_needs_a_version(): void
    {
        $this->expectException(ValidationException::class);
        app(SendReleaseNotificationAction::class)->execute(
            $this->release(),
            $this->payload(SendReleaseNotificationAction::AUDIENCE_EXACT),
            false,
        );
    }
}
