<?php

// app/Models/AppRelease.php
declare(strict_types=1);

namespace App\Models;

use App\Enums\OsType;
use App\Enums\ReleaseStatus;
use App\Enums\ReleaseUpdatePolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class AppRelease extends Model
{
    protected $fillable = [
        'platform',
        'version',
        'min_required_version',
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

    public function events(): HasMany
    {
        return $this->hasMany(AppReleaseEvent::class, 'app_release_id')
            ->latest();
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(AppNotification::class, 'release_id');
    }

    public function latestNotification(): HasOne
    {
        return $this->hasOne(AppNotification::class, 'release_id')
            ->latestOfMany();
    }
}
