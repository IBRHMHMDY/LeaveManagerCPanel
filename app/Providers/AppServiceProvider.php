<?php

// app/Providers/AppServiceProvider.php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Kreait\Firebase\Contract\Messaging;
use Kreait\Firebase\Factory;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Messaging::class, function ($app) {
            // read from config, not env(), so config:cache does not break the path
            $configured = (string) config('firebase.credentials');
            // accepts absolute, project-root relative, or storage/ relative
            if (str_starts_with($configured, '/')) {
                $credentialsPath = $configured;
            } elseif (is_file(base_path($configured))) {
                $credentialsPath = base_path($configured);
            } else {
                $credentialsPath = storage_path($configured);
            }

            return (new Factory)
                ->withServiceAccount($credentialsPath)
                ->createMessaging();
        });
    }

    public function boot(): void
    {
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }
        // API rate limits. The app sends device_id on almost every call,
        // so the first cap is per device, the second is a per-IP safety net.
        RateLimiter::for('api', function (Request $request) {
            $device = (string) $request->input('device_id', '');
            $by = $device !== ''
                ? 'device:'.$device
                : 'ip:'.$request->ip();

            return [
                Limit::perMinute(30)->by($by),
                Limit::perMinute(300)->by('ip:'.$request->ip()),
            ];
        });
    }
}
