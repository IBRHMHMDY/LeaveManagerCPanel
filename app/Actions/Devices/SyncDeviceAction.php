<?php

// app/Actions/Devices/SyncDeviceAction.php
declare(strict_types=1);

namespace App\Actions\Devices;

use App\Data\SyncDeviceData;
use App\Models\Device;
use Illuminate\Support\Facades\DB;
use Throwable;

final readonly class SyncDeviceAction
{
    public function __construct(
        private SubscribeDeviceToTopicAction $subscribeToTopic,
    ) {}

    /**
     * @throws Throwable
     */
    public function execute(SyncDeviceData $data): Device
    {
        $device = DB::transaction(function () use ($data): Device {
            return Device::query()->updateOrCreate(
                ['remote_id' => $data->remoteId],
                [
                    'os_type' => $data->osType,
                    'fcm_token' => $data->fcmToken,
                    'app_version' => $data->appVersion,
                    'last_active_at' => now(),
                ]
            );
        });
        if (filled($device->fcm_token)
        && ($device->wasRecentlyCreated || $device->wasChanged('fcm_token'))) {
            $this->subscribeToTopic->execute($device->fcm_token);
        }

        return $device;
    }
}
