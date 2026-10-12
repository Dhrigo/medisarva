<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

/**
 * Real-time Metrics Service
 * Tracks application metrics for SigNoz monitoring
 */
class MetricsService
{
    /**
     * Track request metric
     */
    public static function trackRequestMetric(
        string $method,
        string $path,
        int $statusCode,
        float $duration,
        array $metadata = []
    ): void {
        $metric = [
            'method' => $method,
            'path' => $path,
            'status_code' => $statusCode,
            'duration_ms' => $duration,
            'timestamp' => now()->toIso8601String(),
            ...$metadata,
        ];

        // Track in SigNoz
        track_event('http.request_metric', $metric);

        // Update aggregated metrics
        self::updateAggregatedMetrics($statusCode, $duration);
    }

    /**
     * Track error metric
     */
    public static function trackErrorMetric(
        string $errorType,
        string $message,
        string $file,
        int $line,
        array $metadata = []
    ): void {
        $metric = [
            'error_type' => $errorType,
            'message' => $message,
            'file' => $file,
            'line' => $line,
            'timestamp' => now()->toIso8601String(),
            ...$metadata,
        ];

        track_event('app.error_metric', $metric);

        // Increment error count
        self::incrementErrorCount();
    }

    /**
     * Track API call metric
     */
    public static function trackApiMetric(
        string $service,
        string $endpoint,
        int $statusCode,
        float $duration,
        array $metadata = []
    ): void {
        $metric = [
            'service' => $service,
            'endpoint' => $endpoint,
            'status_code' => $statusCode,
            'duration_ms' => $duration,
            'success' => $statusCode >= 200 && $statusCode < 300,
            'timestamp' => now()->toIso8601String(),
            ...$metadata,
        ];

        track_event('api.call_metric', $metric);

        // Update API metrics
        self::updateApiMetrics($service, $statusCode, $duration);
    }

    /**
     * Track database query metric
     */
    public static function trackDatabaseMetric(
        string $query,
        float $duration,
        bool $slow = false,
        array $metadata = []
    ): void {
        $metric = [
            'query' => substr($query, 0, 255),
            'duration_ms' => $duration,
            'is_slow' => $slow,
            'timestamp' => now()->toIso8601String(),
            ...$metadata,
        ];

        track_event('database.query_metric', $metric);

        if ($slow) {
            self::incrementSlowQueryCount();
        }
    }

    /**
     * Track cache metric
     */
    public static function trackCacheMetric(
        string $operation,
        string $key,
        bool $hit,
        float $duration,
        array $metadata = []
    ): void {
        $metric = [
            'operation' => $operation,
            'key' => $key,
            'hit' => $hit,
            'duration_ms' => $duration,
            'timestamp' => now()->toIso8601String(),
            ...$metadata,
        ];

        track_event('cache.operation_metric', $metric);

        // Update cache metrics
        self::updateCacheMetrics($hit);
    }

    /**
     * Get real-time metrics summary
     */
    public static function getMetricsSummary(): array
    {
        $now = now();
        $oneHourAgo = $now->copy()->subHour();

        return [
            'timestamp' => $now->toIso8601String(),
            'period' => 'last_hour',
            'requests' => [
                'total' => Cache::get('metrics:requests:total', 0),
                'success' => Cache::get('metrics:requests:success', 0),
                'errors' => Cache::get('metrics:requests:errors', 0),
                'avg_duration_ms' => Cache::get('metrics:requests:avg_duration', 0),
            ],
            'errors' => [
                'total' => Cache::get('metrics:errors:total', 0),
                'rate_percent' => self::calculateErrorRate(),
            ],
            'api_calls' => [
                'total' => Cache::get('metrics:api:total', 0),
                'success' => Cache::get('metrics:api:success', 0),
                'failures' => Cache::get('metrics:api:failures', 0),
                'avg_duration_ms' => Cache::get('metrics:api:avg_duration', 0),
            ],
            'database' => [
                'queries' => Cache::get('metrics:db:queries', 0),
                'slow_queries' => Cache::get('metrics:db:slow_queries', 0),
                'avg_duration_ms' => Cache::get('metrics:db:avg_duration', 0),
            ],
            'cache' => [
                'hits' => Cache::get('metrics:cache:hits', 0),
                'misses' => Cache::get('metrics:cache:misses', 0),
                'hit_rate_percent' => self::calculateCacheHitRate(),
            ],
        ];
    }

    /**
     * Update aggregated request metrics
     */
    private static function updateAggregatedMetrics(int $statusCode, float $duration): void
    {
        $totalRequests = Cache::get('metrics:requests:total', 0) + 1;
        $totalDuration = Cache::get('metrics:requests:total_duration', 0) + $duration;

        Cache::put('metrics:requests:total', $totalRequests, 3600);
        Cache::put('metrics:requests:total_duration', $totalDuration, 3600);
        Cache::put('metrics:requests:avg_duration', $totalDuration / $totalRequests, 3600);

        if ($statusCode >= 200 && $statusCode < 300) {
            $success = Cache::get('metrics:requests:success', 0) + 1;
            Cache::put('metrics:requests:success', $success, 3600);
        } else {
            $errors = Cache::get('metrics:requests:errors', 0) + 1;
            Cache::put('metrics:requests:errors', $errors, 3600);
        }
    }

    /**
     * Update API metrics
     */
    private static function updateApiMetrics(string $service, int $statusCode, float $duration): void
    {
        $total = Cache::get('metrics:api:total', 0) + 1;
        $totalDuration = Cache::get('metrics:api:total_duration', 0) + $duration;

        Cache::put('metrics:api:total', $total, 3600);
        Cache::put('metrics:api:total_duration', $totalDuration, 3600);
        Cache::put('metrics:api:avg_duration', $totalDuration / $total, 3600);

        if ($statusCode >= 200 && $statusCode < 300) {
            $success = Cache::get('metrics:api:success', 0) + 1;
            Cache::put('metrics:api:success', $success, 3600);
        } else {
            $failures = Cache::get('metrics:api:failures', 0) + 1;
            Cache::put('metrics:api:failures', $failures, 3600);
        }
    }

    /**
     * Update cache metrics
     */
    private static function updateCacheMetrics(bool $hit): void
    {
        if ($hit) {
            $hits = Cache::get('metrics:cache:hits', 0) + 1;
            Cache::put('metrics:cache:hits', $hits, 3600);
        } else {
            $misses = Cache::get('metrics:cache:misses', 0) + 1;
            Cache::put('metrics:cache:misses', $misses, 3600);
        }
    }

    /**
     * Increment error count
     */
    private static function incrementErrorCount(): void
    {
        $total = Cache::get('metrics:errors:total', 0) + 1;
        Cache::put('metrics:errors:total', $total, 3600);
    }

    /**
     * Increment slow query count
     */
    private static function incrementSlowQueryCount(): void
    {
        $slow = Cache::get('metrics:db:slow_queries', 0) + 1;
        Cache::put('metrics:db:slow_queries', $slow, 3600);
    }

    /**
     * Calculate error rate
     */
    private static function calculateErrorRate(): float
    {
        $total = Cache::get('metrics:requests:total', 0);
        $errors = Cache::get('metrics:requests:errors', 0);

        if ($total === 0) {
            return 0;
        }

        return round(($errors / $total) * 100, 2);
    }

    /**
     * Calculate cache hit rate
     */
    private static function calculateCacheHitRate(): float
    {
        $hits = Cache::get('metrics:cache:hits', 0);
        $misses = Cache::get('metrics:cache:misses', 0);
        $total = $hits + $misses;

        if ($total === 0) {
            return 0;
        }

        return round(($hits / $total) * 100, 2);
    }
}
