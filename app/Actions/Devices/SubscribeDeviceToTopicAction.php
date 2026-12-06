<?php

// app/Actions/Devices/SubscribeDeviceToTopicAction.php
declare(strict_types=1);

namespace App\Actions\Devices;

use Illuminate\Support\Facades\Log;
use Kreait\Firebase\Contract\Messaging;
use Throwable;

final class SubscribeDeviceToTopicAction
{
    public function execute(string $fcmToken): bool
    {
        $topic = (string) config('mobile.topic');
        try {
            $result = app(Messaging::class)->subscribeToTopic($topic, $fcmToken);
            $status = $result[$topic][$fcmToken] ?? 'UNKNOWN';
            if ($status !== 'OK') {
                Log::warning('FCM topic subscription rejected', ['status' => $status]);

                return false;
            }

            return true;
        } catch (Throwable $e) {
            Log::warning('FCM topic subscription failed', ['error' => $e->getMessage()]);

            return false;
        }
    }
}
