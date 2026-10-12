<?php

namespace App\Http\Controllers;

use App\Services\MetricsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MetricsController extends Controller
{
    /**
     * Track frontend metrics
     */
    public function trackFrontendMetrics(Request $request): JsonResponse
    {
        $metric = $request->input('metric', []);
        $serviceName = $request->input('service_name', 'laravel-klinik-app-frontend');

        // Track in SigNoz
        track_event('frontend.metric', [
            'service' => $serviceName,
            'event_type' => $metric['event_type'] ?? 'unknown',
            'metric' => $metric,
            'user_agent' => $request->userAgent(),
            'ip' => $request->ip(),
        ]);

        return response()->json(['success' => true]);
    }

    /**
     * Get real-time metrics summary
     */
    public function getMetricsSummary(): JsonResponse
    {
        $summary = MetricsService::getMetricsSummary();

        return response()->json($summary);
    }

    /**
     * Get health status
     */
    public function getHealthStatus(): JsonResponse
    {
        $health = [
            'application' => (new HealthController)->check()->getData(true),
            'frontend' => $this->getFrontendHealth(),
            'timestamp' => now()->toIso8601String(),
        ];

        return response()->json($health);
    }

    /**
     * Get frontend health
     */
    private function getFrontendHealth(): array
    {
        // This would be populated by frontend monitoring
        return [
            'status' => 'healthy',
            'errors_count' => 0,
            'last_error' => null,
        ];
    }
}
