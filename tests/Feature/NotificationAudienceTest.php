<?php

namespace Tests\Feature;

use App\Models\Device;
use App\Support\NotificationAudience;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationAudienceTest extends TestCase
{
    use RefreshDatabase;

    private int $counter = 0;

    private function device(
        ?string $version,
        string $os = 'android',
        bool $withToken = true,
    ): Device {
        $this->counter++;

        return Device::query()->create([
            'remote_id' => 'device-'.$this->counter,
            'fcm_token' => $withToken ? 'token-'.$this->counter : null,
            'os_type' => $os,
            'app_version' => $version,
            'last_active_at' => now(),
        ]);
    }

    public function test_only_older_versions_are_in_the_audience(): void
    {
        $this->device('1.4.0');
        $this->device('1.4.1');
        $this->device('1.4.2');
        $this->assertSame(
            2,
            NotificationAudience::estimate(null, null, '1.4.2')['total'],
        );
    }

    public function test_a_higher_number_is_not_below_a_lower_one(): void
    {
        // 1.4.10 is newer than 1.4.2, though it sorts lower as text
        $this->device('1.4.10');
        $this->assertSame(
            0,
            NotificationAudience::estimate(null, null, '1.4.2')['total'],
        );
        $this->assertSame(
            1,
            NotificationAudience::estimate(null, null, '1.4.11')['total'],
        );
    }

    public function test_a_build_suffix_and_a_v_prefix_are_ignored(): void
    {
        $this->device('1.4.1+9');
        $this->device('v1.4.0');
        $this->assertSame(
            2,
            NotificationAudience::estimate(null, null, '1.4.2')['total'],
        );
    }

    public function test_a_device_with_no_version_is_never_older(): void
    {
        $this->device(null);
        $this->device('');
        $counts = NotificationAudience::estimate(null, null, '9.9.9');
        $this->assertSame(0, $counts['total']);
        $this->assertSame(2, $counts['unknown']);
    }

    public function test_devices_without_a_token_are_not_in_the_audience(): void
    {
        $this->device('1.4.0', 'android', false);
        $this->device('1.4.0');
        $this->assertSame(
            1,
            NotificationAudience::estimate(null, null, '1.4.2')['total'],
        );
        $this->assertCount(1, NotificationAudience::tokens(null, null, '1.4.2'));
    }

    public function test_the_platform_filter_applies_to_the_older_audience(): void
    {
        $this->device('1.4.0', 'android');
        $this->device('1.4.0', 'ios');
        $this->assertSame(
            1,
            NotificationAudience::estimate('android', null, '1.4.2')['total'],
        );
    }

    public function test_an_empty_segment_matches_nothing(): void
    {
        $this->device('1.4.1');
        $this->assertSame(
            0,
            NotificationAudience::estimate('android', '0.0.0')['total'],
        );
        $this->assertCount(0, NotificationAudience::tokens('android', '0.0.0'));
    }

    public function test_no_segment_at_all_means_everyone(): void
    {
        $this->assertTrue(NotificationAudience::isEveryone(null, null, null));
        $this->assertTrue(NotificationAudience::isEveryone('', '', ''));
        $this->assertFalse(NotificationAudience::isEveryone(null, null, '1.4.2'));
        $this->assertFalse(NotificationAudience::isEveryone('android', null, null));
    }

    public function test_active_counts_only_recent_syncs(): void
    {
        $this->device('1.4.0');
        $old = $this->device('1.4.0');
        $old->update(['last_active_at' => now()->subDays(45)]);
        $counts = NotificationAudience::estimate(null, null, '1.4.2');
        $this->assertSame(2, $counts['total']);
        $this->assertSame(1, $counts['active']);
    }
}
