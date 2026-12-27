<?php

// app/Models/AppReleaseEvent.php
declare(strict_types=1);

namespace App\Models;

use App\Enums\OsType;
use App\Enums\ReleaseEventAction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AppReleaseEvent extends Model
{
    protected $fillable = [
        'app_release_id',
        'platform',
        'action',
        'version',
        'previous_version',
        'min_required_version',
        'store_url',
        'maintenance_mode',
        'note',
    ];

    protected $table = 'release_events';

    protected function casts(): array
    {
        return [
            'platform' => OsType::class,
            'action' => ReleaseEventAction::class,
            'maintenance_mode' => 'boolean',
        ];
    }

    public function release(): BelongsTo
    {
        return $this->belongsTo(AppRelease::class, 'app_release_id');
    }
}
