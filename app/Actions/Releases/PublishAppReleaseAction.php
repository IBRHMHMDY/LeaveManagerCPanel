<?php
 
// app/Actions/Releases/PublishAppReleaseAction.php
 
declare(strict_types=1);
 
namespace App\Actions\Releases;
 
use App\Enums\ReleaseStatus;
use App\Enums\ReleaseUpdatePolicy;
use App\Models\AppRelease;
use App\Models\AppVersion;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
 
final class PublishAppReleaseAction
{
    public function execute(AppRelease $release): AppRelease
    {
        if ($release->status !== ReleaseStatus::Draft) {
            throw ValidationException::withMessages([
                'release' => 'This release is not a draft',
            ]);
        }
 
        return DB::transaction(function () use ($release): AppRelease {
            // صف واحد لكل منصة: بنقفل الصف ونعدله، مش بنعمل صف جديد
            $versionRow = AppVersion::query()
                ->where('platform', $release->platform->value)
                ->lockForUpdate()
                ->first();
 
            $published = $versionRow?->latest_version;
 
            if ($published !== null && $published !== ''
                && version_compare($release->version, $published, '<=')) {
                throw ValidationException::withMessages([
                    'release' => "Version {$release->version} is not higher " . 
                    "than the published version {$published}"
                ]);
            }
 
            $min = $versionRow?->min_required_version;
 
            if ($release->update_policy === ReleaseUpdatePolicy::Forced
                && ($min === null || $min === ''
                    || version_compare($release->version, $min, '>'))) {
                $min = $release->version;
            }
 
            $payload = [
                'latest_version' => $release->version,
                'release_notes' => $release->release_notes,
                'store_url' => $release->store_url,
                'current_release_id' => $release->id,
            ];
 
            if ($versionRow === null) {
                $payload['platform'] = $release->platform->value;
                $payload['min_required_version'] = $min ?? '0.0.0';
                AppVersion::query()->create($payload);
            } else {
                $payload['min_required_version'] = $min
                    ?? $versionRow->min_required_version;
                $versionRow->update($payload);
            }
 
            AppRelease::query()
                ->where('platform', $release->platform->value)
                ->where('status', ReleaseStatus::Published->value)
                ->whereKeyNot($release->getKey())
                ->update(['status' => ReleaseStatus::Superseded->value]);
 
            $release->update([
                'status' => ReleaseStatus::Published->value,
                'published_at' => now(),
            ]);
 
            return $release->refresh();
        });
    }
}
