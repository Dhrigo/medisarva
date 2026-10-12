<?php

namespace App\Providers;

use App\Services\ObservabilityService;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\ServiceProvider;

/**
 * Service Provider untuk Redis Command Tracking
 *
 * Provider ini mendaftarkan event listeners untuk semua Redis commands
 * dan mengirimnya ke SigNoz untuk monitoring.
 *
 * Redis events yang di-track:
 * - Executed: Ketika command dijalankan
 */
class RedisTrackingServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // Jika redis tracking disabled, skip
        if (! config('signoz.instrumentation.redis')) {
            return;
        }

        // Track all Redis commands
        Redis::listen(function ($event) {
            $this->trackCommand($event);
        });
    }

    /**
     * Track Redis command
     */
    private function trackCommand($event): void
    {
        try {
            // Extract command details
            $command = $event->command;
            $parameters = $event->parameters;
            $duration = $event->time; // in milliseconds
            $connection = $event->connection;

            // Build command string
            $commandStr = strtoupper($command);
            if (! empty($parameters)) {
                $commandStr .= ' '.implode(' ', array_slice($parameters, 0, 3));
            }

            // Track the command
            ObservabilityService::trackRedisCommand(
                command: $command,
                duration: $duration,
                args: $parameters
            );
        } catch (\Exception $e) {
            // Silently ignore tracking errors to prevent breaking the application
        }
    }
}
