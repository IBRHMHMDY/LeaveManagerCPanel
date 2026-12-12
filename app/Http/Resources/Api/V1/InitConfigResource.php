<?php

// app/Http/Resources/Api/V1/InitConfigResource.php
declare(strict_types=1);

namespace App\Http\Resources\Api\V1;

use App\Data\InitConfigData;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin InitConfigData */
class InitConfigResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        /** @var InitConfigData $config */
        $config = $this->resource;

        return [
            // the names app_update_model.dart actually reads
            'is_maintenance' => $config->isMaintenance,
            'needs_force_update' => $config->needsForceUpdate,
            'needs_optional_update' => $config->needsOptionalUpdate,
            'maintenance_message' => $config->maintenanceMessage,
            'release_notes' => $config->releaseNotes,
            'store_url' => $config->storeUrl,
            // old keys stay as they are so published app versions are not affected
            'maintenance_mode' => $config->isMaintenance,
            'latest_version' => $config->latestVersion,
            'min_required_version' => $config->minRequiredVersion,
        ];
    }
}
