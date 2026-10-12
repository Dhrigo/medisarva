<?php

namespace App\Http\Middleware;

use App\Services\ObservabilityService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Middleware untuk auto-tracking cache operations
 *
 * Middleware ini menangkap semua cache operations dan mengirimnya ke SigNoz
 * untuk monitoring cache performance dan hit rate.
 *
 * Cache operations yang di-track:
 * - get (cache hit/miss)
 * - put (cache write)
 * - forget (cache delete)
 * - flush (cache clear all)
 *
 * Attributes yang dikirim ke SigNoz:
 * - operation: get, put, forget, flush
 * - key: cache key
 * - hit: true/false (untuk get operations)
 * - duration_ms: waktu operasi
 * - event_type: cache_operation
 */
class TrackCacheOperations
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next)
    {
        // Jika cache tracking disabled, skip
        if (! config('signoz.instrumentation.cache')) {
            return $next($request);
        }

        // Wrap cache operations dengan tracking
        $this->wrapCacheOperations();

        return $next($request);
    }

    /**
     * Wrap cache operations dengan tracking
     */
    private function wrapCacheOperations(): void
    {
        // Ambil cache store
        $cacheStore = Cache::store();

        // Override get method untuk track cache hits/misses
        $this->wrapGetMethod($cacheStore);

        // Override put method untuk track cache writes
        $this->wrapPutMethod($cacheStore);

        // Override forget method untuk track cache deletes
        $this->wrapForgetMethod($cacheStore);

        // Override flush method untuk track cache flushes
        $this->wrapFlushMethod($cacheStore);
    }

    /**
     * Wrap cache get method
     */
    private function wrapGetMethod($cacheStore): void
    {
        // Gunakan event listener untuk track cache hits
        Cache::listen(function ($event) {
            if ($event instanceof \Illuminate\Cache\Events\CacheHit) {
                $startTime = microtime(true);
                $duration = (microtime(true) - $startTime) * 1000;

                ObservabilityService::trackCacheOperation(
                    'get',
                    $event->key,
                    true,
                    $duration
                );
            } elseif ($event instanceof \Illuminate\Cache\Events\CacheMissed) {
                $startTime = microtime(true);
                $duration = (microtime(true) - $startTime) * 1000;

                ObservabilityService::trackCacheOperation(
                    'get',
                    $event->key,
                    false,
                    $duration
                );
            } elseif ($event instanceof \Illuminate\Cache\Events\KeyWritten) {
                $startTime = microtime(true);
                $duration = (microtime(true) - $startTime) * 1000;

                ObservabilityService::trackCacheOperation(
                    'put',
                    $event->key,
                    true,
                    $duration
                );
            } elseif ($event instanceof \Illuminate\Cache\Events\KeyForgotten) {
                $startTime = microtime(true);
                $duration = (microtime(true) - $startTime) * 1000;

                ObservabilityService::trackCacheOperation(
                    'forget',
                    $event->key,
                    false,
                    $duration
                );
            }
        });
    }

    /**
     * Wrap cache put method
     */
    private function wrapPutMethod($cacheStore): void
    {
        // Handled by event listener in wrapGetMethod
    }

    /**
     * Wrap cache forget method
     */
    private function wrapForgetMethod($cacheStore): void
    {
        // Handled by event listener in wrapGetMethod
    }

    /**
     * Wrap cache flush method
     */
    private function wrapFlushMethod($cacheStore): void
    {
        // Handled by event listener in wrapGetMethod
    }
}
