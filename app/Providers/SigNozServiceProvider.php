<?php

namespace App\Providers;

use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\ServiceProvider;

/**
 * SigNoz Service Provider
 *
 * Auto-registers SigNoz monitoring for the application.
 * No manual configuration needed - just set SIGNOZ_ENABLED=true in .env
 */
class SigNozServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        // Only register if SigNoz is enabled
        if (! config('signoz.enabled')) {
            return;
        }

        // Register OpenTelemetry Service Provider
        $this->app->register(\App\Providers\OpenTelemetryServiceProvider::class);
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // Only bootstrap if SigNoz is enabled
        if (! config('signoz.enabled')) {
            return;
        }

        // Auto-register HTTP tracking middleware
        $this->registerHttpTrackingMiddleware();

        // Note: Avoid logging here to prevent infinite loop during bootstrap
        // SigNoz is now enabled and ready to receive logs
    }

    /**
     * Register HTTP tracking middleware automatically
     */
    private function registerHttpTrackingMiddleware(): void
    {
        // The middleware is registered via bootstrap/app.php
        // This method is here for documentation purposes
    }
}
