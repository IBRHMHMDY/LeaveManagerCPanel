<?php

// app/Models/AppVersion.php
declare(strict_types=1);

namespace App\Models;

use App\Enums\OsType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AppVersion extends Model
{
    protected $fillable = [
        'platform',
        'current_release_id',
        'latest_version',
        'min_required_version',
        'maintenance_mode',
        'maintenance_message',
        'release_notes',
        'store_url',
    ];

    protected function casts(): array
    {
        return [
            'platform' => OsType::class,
            'maintenance_mode' => 'boolean',
        ];
    }

    public function currentRelease(): BelongsTo
    {
        return $this->belongsTo(AppRelease::class, 'current_release_id');
    }
}
