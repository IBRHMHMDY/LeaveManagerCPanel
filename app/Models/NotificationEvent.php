<?php

// app/Models/NotificationEvent.php
declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NotificationEvent extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'notification_id',
        'device_id',
        'event',
        'created_at',
    ];
}
