<?php

namespace App\Providers;

use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Kreait\Firebase\Contract\Messaging;
use Kreait\Firebase\Factory;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(Messaging::class, function ($app) {
            $configured = (string) env('FIREBASE_CREDENTIALS', 'app/private/firebase_credentials.json');
            // Accepts an absolute path, a path relative to the project root
            // (storage/app/...), or a path relative to storage/ (app/private/...).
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

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }
    }
}
