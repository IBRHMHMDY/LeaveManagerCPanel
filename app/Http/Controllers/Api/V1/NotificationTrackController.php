<?php

// app/Http/Controllers/Api/V1/NotificationTrackController.php
declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\V1\TrackNotificationRequest;
use App\Models\NotificationEvent;
use Illuminate\Http\JsonResponse;

final class NotificationTrackController
{
    public function __invoke(TrackNotificationRequest $request): JsonResponse
    {
        NotificationEvent::query()->insertOrIgnore([
            'notification_id' => (int) $request->validated('notification_id'),
            'device_id' => $request->validated('device_id'),
            'event' => $request->validated('event'),
            'created_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Event recorded',
        ]);
    }
}
