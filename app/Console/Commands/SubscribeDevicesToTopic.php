<?php

// app/Console/Commands/SubscribeDevicesToTopic.php
declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Device;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;
use Kreait\Firebase\Contract\Messaging;
use Throwable;

final class SubscribeDevicesToTopic extends Command
{
    protected $signature = 'devices:subscribe-topic';

    protected $description = 'Subscribe every registered device token to the broadcast topic';

    public function handle(): int
    {
        $topic = (string) config('mobile.topic');
        $ok = 0;
        $failed = 0;
        Device::query()
            ->whereNotNull('fcm_token')
            ->where('fcm_token', '!=', '')
            ->chunkById(500, function (Collection $devices) use ($topic, &$ok, &$failed): void {
                $tokens = $devices->pluck('fcm_token')->all();
                try {
                    $result = app(Messaging::class)->subscribeToTopic($topic, $tokens);
                    foreach ($result[$topic] ?? [] as $status) {
                        $status === 'OK' ? $ok++ : $failed++;
                    }
                } catch (Throwable $e) {
                    $failed += count($tokens);
                    $this->error('Batch failed: '.$e->getMessage());
                }
            });
        $this->info("Subscribed: {$ok}, failed: {$failed}");

        return self::SUCCESS;
    }
}
