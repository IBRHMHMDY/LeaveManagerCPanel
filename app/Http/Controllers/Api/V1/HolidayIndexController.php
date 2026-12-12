<?php

// app/Http/Controllers/Api/V1/HolidayIndexController.php
declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\Api\V1\HolidayResource;
use App\Models\Holiday;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class HolidayIndexController
{
    public function __invoke(): AnonymousResourceCollection
    {
        $holidays = Holiday::query()
            ->orderBy('start_date')
            ->orderBy('id')
            ->get();

        return HolidayResource::collection($holidays);
    }
}
