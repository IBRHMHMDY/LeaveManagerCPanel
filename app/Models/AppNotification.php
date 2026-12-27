<?php

// app/Models/AppNotification.php
declare(strict_types=1);

namespace App\Models;

use App\Enums\AppNotificationStatus;
use App\Enums\AppNotificationType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AppNotification extends Model
{
    protected $fillable = [
        'release_id',
        'title',
        'body',
        'type',
        'status',
        'scheduled_at',
        'target_os',
        'target_app_version',
        'target_version_below',
        'targeted_devices',
    ];

    protected function casts(): array
    {
        return [
            'type' => AppNotificationType::class,
            'status' => AppNotificationStatus::class,
            'scheduled_at' => 'datetime',
            'targeted_devices' => 'integer',
        ];
    }

    public function release(): BelongsTo
    {
        return $this->belongsTo(AppRelease::class, 'release_id');
    }
}
