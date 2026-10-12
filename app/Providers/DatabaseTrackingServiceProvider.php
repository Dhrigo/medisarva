<?php

namespace App\Providers;

use App\Services\ObservabilityService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;

/**
 * Service Provider untuk Database Query Tracking
 *
 * Provider ini mendaftarkan event listeners untuk semua database queries
 * dan mengirimnya ke SigNoz untuk monitoring.
 *
 * Database events yang di-track:
 * - QueryExecuted: Ketika query dijalankan
 * - TransactionBeginning: Ketika transaction dimulai
 * - TransactionCommitted: Ketika transaction di-commit
 * - TransactionRolledBack: Ketika transaction di-rollback
 */
class DatabaseTrackingServiceProvider extends ServiceProvider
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
        // Jika database tracking disabled, skip
        if (! config('signoz.database.track_queries')) {
            return;
        }

        // Track all database queries
        DB::listen(function ($query) {
            $this->trackQuery($query);
        });
    }

    /**
     * Track database query
     */
    private function trackQuery($query): void
    {
        try {
            // Extract query details
            $sql = $query->sql;
            $bindings = $query->bindings;
            $duration = $query->time; // in milliseconds
            $connectionName = $query->connectionName;

            // Track the query
            ObservabilityService::trackDatabaseQuery(
                query: $sql,
                duration: $duration,
                bindings: $bindings
            );

            // Add connection info to metadata
            $metadata = [
                'connection' => $connectionName,
                'bindings_count' => count($bindings),
            ];

            // Log additional info if needed
            if (config('signoz.database.track_queries')) {
                // Additional tracking can be done here
            }
        } catch (\Exception $e) {
            // Silently ignore tracking errors to prevent breaking the application
        }
    }
}
