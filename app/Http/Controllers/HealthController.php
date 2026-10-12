<?php

namespace App\Http\Controllers;

use App\Services\ObservabilityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;

class HealthController extends Controller
{
    /**
     * Application health check endpoint
     * Returns comprehensive health status of the application
     */
    public function check(): JsonResponse
    {
        $startTime = microtime(true);

        $health = [
            'status' => 'up',
            'timestamp' => now()->toIso8601String(),
            'uptime' => $this->getUptime(),
            'services' => [
                'database' => $this->checkDatabase(),
                'redis' => $this->checkRedis(),
                'cache' => $this->checkCache(),
                'disk_space' => $this->checkDiskSpace(),
                'memory' => $this->checkMemory(),
            ],
            'response_time_ms' => round((microtime(true) - $startTime) * 1000, 2),
        ];

        // Determine overall status
        $health['overall_status'] = $this->determineOverallStatus($health['services']);

        // Track health check
        try {
            ObservabilityService::trackEvent('app.health_check', [
                'overall_status' => $health['overall_status'],
                'database' => $health['services']['database']['status'],
                'redis' => $health['services']['redis']['status'],
                'cache' => $health['services']['cache']['status'],
                'memory_usage_percent' => $health['services']['memory']['usage_percent'],
                'disk_usage_percent' => $health['services']['disk_space']['usage_percent'],
            ]);
        } catch (\Exception $e) {
            // Silently fail - don't block health check
        }

        $statusCode = $health['overall_status'] === 'healthy' ? 200 : 503;

        return response()->json($health, $statusCode);
    }

    /**
     * Check database connection
     */
    private function checkDatabase(): array
    {
        try {
            $start = microtime(true);
            DB::connection()->getPdo();
            $duration = round((microtime(true) - $start) * 1000, 2);

            return [
                'status' => 'healthy',
                'response_time_ms' => $duration,
                'message' => 'Database connection OK',
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'unhealthy',
                'error' => $e->getMessage(),
                'message' => 'Database connection failed',
            ];
        }
    }

    /**
     * Check Redis connection
     */
    private function checkRedis(): array
    {
        try {
            $start = microtime(true);
            Redis::ping();
            $duration = round((microtime(true) - $start) * 1000, 2);

            return [
                'status' => 'healthy',
                'response_time_ms' => $duration,
                'message' => 'Redis connection OK',
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'degraded',
                'error' => $e->getMessage(),
                'message' => 'Redis connection failed (optional)',
            ];
        }
    }

    /**
     * Check cache
     */
    private function checkCache(): array
    {
        try {
            $start = microtime(true);
            Cache::put('health_check', 'ok', 60);
            $value = Cache::get('health_check');
            $duration = round((microtime(true) - $start) * 1000, 2);

            if ($value === 'ok') {
                return [
                    'status' => 'healthy',
                    'response_time_ms' => $duration,
                    'message' => 'Cache OK',
                ];
            }

            return [
                'status' => 'unhealthy',
                'message' => 'Cache write/read failed',
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'degraded',
                'error' => $e->getMessage(),
                'message' => 'Cache check failed',
            ];
        }
    }

    /**
     * Check disk space
     */
    private function checkDiskSpace(): array
    {
        try {
            $totalSpace = disk_total_space('/');
            $freeSpace = disk_free_space('/');
            $usedSpace = $totalSpace - $freeSpace;
            $usagePercent = round(($usedSpace / $totalSpace) * 100, 2);

            $status = $usagePercent > 90 ? 'unhealthy' : ($usagePercent > 75 ? 'degraded' : 'healthy');

            return [
                'status' => $status,
                'total_gb' => round($totalSpace / (1024 ** 3), 2),
                'used_gb' => round($usedSpace / (1024 ** 3), 2),
                'free_gb' => round($freeSpace / (1024 ** 3), 2),
                'usage_percent' => $usagePercent,
                'message' => "Disk usage: {$usagePercent}%",
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'unknown',
                'error' => $e->getMessage(),
                'message' => 'Could not determine disk space',
            ];
        }
    }

    /**
     * Check memory usage
     */
    private function checkMemory(): array
    {
        try {
            $memoryUsage = memory_get_usage(true);
            $memoryLimit = $this->getMemoryLimit();
            $usagePercent = round(($memoryUsage / $memoryLimit) * 100, 2);

            $status = $usagePercent > 90 ? 'unhealthy' : ($usagePercent > 75 ? 'degraded' : 'healthy');

            return [
                'status' => $status,
                'usage_mb' => round($memoryUsage / (1024 ** 2), 2),
                'limit_mb' => round($memoryLimit / (1024 ** 2), 2),
                'usage_percent' => $usagePercent,
                'message' => "Memory usage: {$usagePercent}%",
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'unknown',
                'error' => $e->getMessage(),
                'message' => 'Could not determine memory usage',
            ];
        }
    }

    /**
     * Get memory limit in bytes
     */
    private function getMemoryLimit(): int
    {
        $limit = ini_get('memory_limit');

        if ($limit === '-1') {
            return 2147483648; // 2GB default
        }

        $limit = trim($limit);
        $last = strtolower($limit[strlen($limit) - 1]);
        $limit = (int) $limit;

        return match ($last) {
            'g' => $limit * (1024 ** 3),
            'm' => $limit * (1024 ** 2),
            'k' => $limit * 1024,
            default => $limit,
        };
    }

    /**
     * Get application uptime
     */
    private function getUptime(): string
    {
        try {
            // For Windows
            if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
                return 'N/A (Windows)';
            }

            // For Linux/Unix
            $uptime = @shell_exec('uptime -p 2>/dev/null');

            return trim($uptime) ?: 'Unknown';
        } catch (\Exception $e) {
            return 'Unknown';
        }
    }

    /**
     * Determine overall status based on services
     */
    private function determineOverallStatus(array $services): string
    {
        $statuses = array_column($services, 'status');

        if (in_array('unhealthy', $statuses)) {
            return 'unhealthy';
        }

        if (in_array('degraded', $statuses)) {
            return 'degraded';
        }

        return 'healthy';
    }
}
