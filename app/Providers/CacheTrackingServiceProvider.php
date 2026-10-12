<?php

namespace App\Providers;

use App\Services\ObservabilityService;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

/**
 * Service Provider untuk Cache Tracking
 *
 * Provider ini mendaftarkan event listeners untuk semua cache operations
 * dan mengirimnya ke SigNoz untuk monitoring.
 *
 * Cache events yang di-track:
 * - CacheHit: Ketika cache key ditemukan
 * - CacheMissed: Ketika cache key tidak ditemukan
 * - KeyWritten: Ketika data ditulis ke cache
 * - KeyForgotten: Ketika data dihapus dari cache
 */
class CacheTrackingServiceProvider extends ServiceProvider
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
        // Jika cache tracking disabled, skip
        if (! config('signoz.instrumentation.cache')) {
            return;
        }

        // Track cache hits
        Event::listen(\Illuminate\Cache\Events\CacheHit::class, function ($event) {
            $this->trackCacheHit($event);
        });

        // Track cache misses
        Event::listen(\Illuminate\Cache\Events\CacheMissed::class, function ($event) {
            $this->trackCacheMiss($event);
        });

        // Track cache writes
        Event::listen(\Illuminate\Cache\Events\KeyWritten::class, function ($event) {
            $this->trackCacheWrite($event);
        });

        // Track cache deletes
        Event::listen(\Illuminate\Cache\Events\KeyForgotten::class, function ($event) {
            $this->trackCacheDelete($event);
        });
    }

    /**
     * Track cache hit
     */
    private function trackCacheHit($event): void
    {
        $startTime = microtime(true);
        $duration = (microtime(true) - $startTime) * 1000;

        ObservabilityService::trackCacheOperation(
            operation: 'get',
            key: $event->key,
            hit: true,
            duration: $duration
        );
    }

    /**
     * Track cache miss
     */
    private function trackCacheMiss($event): void
    {
        $startTime = microtime(true);
        $duration = (microtime(true) - $startTime) * 1000;

        ObservabilityService::trackCacheOperation(
            operation: 'get',
            key: $event->key,
            hit: false,
            duration: $duration
        );
    }

    /**
     * Track cache write
     */
    private function trackCacheWrite($event): void
    {
        $startTime = microtime(true);
        $duration = (microtime(true) - $startTime) * 1000;

        ObservabilityService::trackCacheOperation(
            operation: 'put',
            key: $event->key,
            hit: true,
            duration: $duration
        );
    }

    /**
     * Track cache delete
     */
    private function trackCacheDelete($event): void
    {
        $startTime = microtime(true);
        $duration = (microtime(true) - $startTime) * 1000;

        ObservabilityService::trackCacheOperation(
            operation: 'forget',
            key: $event->key,
            hit: false,
            duration: $duration
        );
    }
}
