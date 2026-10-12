<?php

namespace App\Http\Middleware;

use App\Services\ObservabilityService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class TrackHttpRequests
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Skip tracking for static files
        $path = $request->getPathInfo();
        $staticExtensions = ['.js', '.css', '.png', '.jpg', '.jpeg', '.gif', '.svg', '.ico', '.webp', '.woff', '.woff2', '.ttf', '.eot'];
        foreach ($staticExtensions as $ext) {
            if (str_ends_with($path, $ext)) {
                return $next($request);
            }
        }

        // Start timer
        $startTime = ObservabilityService::startTimer();

        // Add request ID for tracing
        $requestId = $request->header('X-Request-ID') ?? \Illuminate\Support\Str::uuid();
        $request->headers->set('X-Request-ID', $requestId);

        // Start OpenTelemetry span if enabled
        $span = null;
        $tracer = null;
        try {
            if (config('signoz.enabled') && config('signoz.traces.enabled')) {
                $tracer = app('otel.tracer');
                $span = $tracer->spanBuilder('HTTP '.$request->getMethod().' '.$path)
                    ->setAttribute('http.method', $request->getMethod())
                    ->setAttribute('http.url', $request->fullUrl())
                    ->setAttribute('http.target', $path)
                    ->setAttribute('http.host', $request->getHost())
                    ->setAttribute('http.scheme', $request->getScheme())
                    ->setAttribute('http.user_agent', $request->header('User-Agent'))
                    ->setAttribute('http.request_id', $requestId)
                    ->startSpan();
            }
        } catch (\Exception $e) {
            // Silently fail if tracing is not available
            @error_log('Failed to start trace span: '.$e->getMessage());
        }

        // Get response
        $response = $next($request);

        // Calculate duration
        $duration = ObservabilityService::getElapsedMs($startTime);

        // End span if started
        if ($span) {
            try {
                $span->setAttribute('http.status_code', $response->getStatusCode());
                $span->setAttribute('http.response_time_ms', $duration);
                if ($response->getStatusCode() >= 400) {
                    $span->setAttribute('error', true);
                }
                $span->end();
            } catch (\Exception $e) {
                @error_log('Failed to end trace span: '.$e->getMessage());
            }
        }

        // Track the request
        try {
            $this->trackRequest($request, $response, $duration, $requestId);
        } catch (\Exception $e) {
            // Log error safely (SigNozHandler has infinite loop protection)
            Log::error('Error tracking HTTP request', [
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);
        }

        return $response;
    }

    /**
     * Track the HTTP request
     */
    private function trackRequest(Request $request, Response $response, float $duration, string $requestId): void
    {
        $method = $request->getMethod();
        $path = $request->getPathInfo();
        $statusCode = $response->getStatusCode();

        $metadata = [
            'request_id' => $requestId,
            'path' => $path,
            'query_string' => $request->getQueryString(),
            'status_code' => $statusCode,
            'duration_ms' => $duration,
            'user_id' => auth()->id(),
            'user_agent' => $request->header('User-Agent'),
            'ip_address' => $request->ip(),
            'referer' => $request->header('Referer'),
        ];

        // Add request body for non-GET requests (if not sensitive)
        if (! in_array($method, ['GET', 'HEAD', 'OPTIONS']) && config('signoz.error_tracking.capture_request_body')) {
            $body = $request->all();
            // Remove sensitive fields
            $sensitiveFields = config('signoz.error_tracking.sensitive_fields', []);
            foreach ($sensitiveFields as $field) {
                unset($body[$field]);
            }
            $metadata['request_body'] = $body;
        }

        // Add response body for errors (if not sensitive)
        if ($statusCode >= 400 && config('signoz.error_tracking.capture_response_body')) {
            try {
                $content = $response->getContent();
                if (is_string($content) && strlen($content) < 10000) {
                    $metadata['response_body'] = substr($content, 0, 1000);
                }
            } catch (\Exception $e) {
                // Ignore errors reading response body
            }
        }

        // Determine log level based on status code
        $level = match (true) {
            $statusCode >= 500 => 'error',
            $statusCode >= 400 => 'warning',
            $statusCode >= 300 => 'info',
            default => 'debug',
        };

        // Log the request
        Log::log($level, "HTTP {$method} {$path}", array_merge([
            'event_type' => 'http_request',
        ], $metadata));

        // Track slow requests
        $threshold = config('signoz.database.slow_query_threshold_ms', 1000);
        if ($duration > $threshold) {
            ObservabilityService::trackSlowOperation(
                "HTTP {$method} {$path}",
                $duration,
                $threshold,
                ['status_code' => $statusCode]
            );
        }
    }
}
