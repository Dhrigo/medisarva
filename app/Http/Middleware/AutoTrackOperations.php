<?php

namespace App\Http\Middleware;

use App\Services\ObservabilityService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Auto Track Operations Middleware
 *
 * Automatically tracks CRUD operations based on HTTP method and response status
 * Works like Telescope - no need to add tracking code in controllers
 */
class AutoTrackOperations
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('signoz.enabled')) {
            return $next($request);
        }

        $start = ObservabilityService::startTimer();
        $response = $next($request);
        $duration = ObservabilityService::getElapsedMs($start);

        try {
            $this->trackOperation($request, $response, $duration);
        } catch (\Exception $e) {
            \Log::error('Error auto-tracking operation', [
                'error' => $e->getMessage(),
            ]);
        }

        return $response;
    }

    /**
     * Track the operation based on request and response
     */
    private function trackOperation(Request $request, Response $response, float $duration): void
    {
        $method = $request->getMethod();
        $path = $request->getPathInfo();
        $statusCode = $response->getStatusCode();

        // Determine operation type from HTTP method
        $operationType = $this->getOperationType($method);

        // Extract entity type and ID from path
        [$entityType, $entityId] = $this->extractEntityInfo($path);

        // Only track if we can determine entity type
        if (! $entityType) {
            return;
        }

        // Determine if operation was successful
        $isSuccess = $statusCode >= 200 && $statusCode < 300;

        // Build tracking data
        $trackingData = [
            'method' => $method,
            'path' => $path,
            'status_code' => $statusCode,
            'duration_ms' => $duration,
            'success' => $isSuccess,
            'user_id' => auth()->id(),
            'ip' => $request->ip(),
        ];

        // Add entity ID if found
        if ($entityId) {
            $trackingData['entity_id'] = $entityId;
        }

        // Track based on operation type
        $eventName = "{$entityType}.{$operationType}";

        if ($isSuccess) {
            ObservabilityService::trackEvent($eventName, $trackingData);
        } else {
            ObservabilityService::trackEvent($eventName, $trackingData);
        }

        // Track slow operations
        if ($duration > config('signoz.database.slow_query_threshold_ms', 1000)) {
            ObservabilityService::trackSlowOperation(
                "{$method} {$path}",
                $duration,
                config('signoz.database.slow_query_threshold_ms', 1000),
                ['entity' => $entityType]
            );
        }
    }

    /**
     * Get operation type from HTTP method
     */
    private function getOperationType(string $method): string
    {
        return match ($method) {
            'POST' => 'created',
            'PUT', 'PATCH' => 'updated',
            'DELETE' => 'deleted',
            'GET' => 'read',
            default => 'accessed',
        };
    }

    /**
     * Extract entity type and ID from path
     *
     * Examples:
     * /api/patients/123 -> ['patient', 123]
     * /api/registrations/456 -> ['registration', 456]
     * /patients/789/edit -> ['patient', 789]
     */
    private function extractEntityInfo(string $path): array
    {
        // Remove leading slash
        $path = ltrim($path, '/');

        // Split path into segments
        $segments = explode('/', $path);

        // Filter out empty segments
        $segments = array_filter($segments);
        $segments = array_values($segments);

        // Need at least 2 segments (entity_type/id or api/entity_type/id)
        if (count($segments) < 2) {
            return [null, null];
        }

        // Handle API routes: /api/patients/123
        if ($segments[0] === 'api' && count($segments) >= 3) {
            $entityType = $this->singularize($segments[1]);
            $entityId = is_numeric($segments[2]) ? (int) $segments[2] : null;

            return [$entityType, $entityId];
        }

        // Handle web routes: /patients/123 or /patients/123/edit
        if (is_numeric($segments[1])) {
            $entityType = $this->singularize($segments[0]);
            $entityId = (int) $segments[1];

            return [$entityType, $entityId];
        }

        // Handle web routes: /patients/123/edit
        if (count($segments) >= 3 && is_numeric($segments[1])) {
            $entityType = $this->singularize($segments[0]);
            $entityId = (int) $segments[1];

            return [$entityType, $entityId];
        }

        return [null, null];
    }

    /**
     * Convert plural to singular
     *
     * Examples:
     * patients -> patient
     * registrations -> registration
     * appointments -> appointment
     */
    private function singularize(string $word): string
    {
        $singularRules = [
            'ies$' => 'y',
            'es$' => '',
            's$' => '',
        ];

        foreach ($singularRules as $rule => $replacement) {
            if (preg_match('/'.$rule.'/', $word)) {
                return preg_replace('/'.$rule.'/', $replacement, $word);
            }
        }

        return $word;
    }
}
