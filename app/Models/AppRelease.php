<?php

// app/Models/AppRelease.php
declare(strict_types=1);

namespace App\Models;

use App\Enums\OsType;
use App\Enums\ReleaseStatus;
use App\Enums\ReleaseUpdatePolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AppRelease extends Model
{
    protected $fillable = [
        'platform',
        'version',
        'build_number',
        'store_url',
        'release_notes',
        'update_policy',
        'status',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'platform' => OsType::class,
            'update_policy' => ReleaseUpdatePolicy::class,
            'status' => ReleaseStatus::class,
            'build_number' => 'integer',
            'published_at' => 'datetime',
        ];
    }

    public function versionRow(): BelongsTo
    {
        return $this->belongsTo(AppVersion::class, 'id', 'current_release_id');
    }
}
