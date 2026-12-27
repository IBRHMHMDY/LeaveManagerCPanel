<?php

namespace Tests\Feature;

use App\Models\AppVersion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InitConfigContractTest extends TestCase
{
    use RefreshDatabase;

    private function version(): AppVersion
    {
        return AppVersion::query()->create([
            'platform' => 'android',
            'latest_version' => '1.4.2',
            'min_required_version' => '1.4.0',
            'maintenance_mode' => false,
            'release_notes' => 'الإصدار ملاحظات',
            'store_url' => 'https://play.google.com/store/apps/details?id=com.ibrahimhamdy.leavemanager',
        ]);
    }

    public function test_the_response_keeps_the_keys_the_app_reads(): void
    {
        $this->version();
        config(['mobile.app_key' => 'test-key']);
        $response = $this->withHeader('X-App-Key', 'test-key')
            ->getJson('/api/v1/init-config?os_type=android&app_version=1.4.1');
        $response->assertOk();
        $response->assertJsonStructure([
            'success',
            'data' => [
                'is_maintenance',
                'needs_force_update',
                'needs_optional_update',
                'maintenance_message',
                'release_notes',
                'store_url',
                'maintenance_mode',
                'latest_version',
                'min_required_version',
            ],
        ]);
        $response->assertJsonPath('data.needs_force_update', false);
        $response->assertJsonPath('data.needs_optional_update', true);
        $response->assertJsonPath('data.latest_version', '1.4.2');
    }

    public function test_a_device_on_the_latest_version_is_asked_for_nothing(): void
    {
        $this->version();
        config(['mobile.app_key' => 'test-key']);
        $response = $this->withHeader('X-App-Key', 'test-key')
            ->getJson('/api/v1/init-config?os_type=android&app_version=1.4.2');
        $response->assertJsonPath('data.needs_force_update', false);
        $response->assertJsonPath('data.needs_optional_update', false);
    }
}
