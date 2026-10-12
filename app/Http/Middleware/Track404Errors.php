<?php

namespace App\Http\Middleware;

use App\Services\ObservabilityService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware untuk menangkap dan track 404 errors
 *
 * Middleware ini menangkap semua 404 errors yang tidak tertangani oleh routes
 * dan mengirimnya ke SigNoz untuk monitoring.
 */
class Track404Errors
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $startTime = ObservabilityService::startTimer();

        // Add request ID for tracing
        $requestId = $request->header('X-Request-ID') ?? \Illuminate\Support\Str::uuid();
        $request->headers->set('X-Request-ID', $requestId);

        try {
            $response = $next($request);

            // Track 404 errors
            if ($response->getStatusCode() === 404) {
                $duration = ObservabilityService::getElapsedMs($startTime);
                $this->track404($request, $response, $duration, $requestId);
            }

            return $response;
        } catch (\Exception $e) {
            // Track exception as 500 error
            $duration = ObservabilityService::getElapsedMs($startTime);
            $this->trackError($request, $e, $duration, $requestId);
            throw $e;
        }
    }

    /**
     * Track 404 errors
     */
    private function track404(Request $request, Response $response, float $duration, string $requestId): void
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
            'error_type' => '404_not_found',
        ];

        // Log 404 as warning
        Log::warning("HTTP {$method} {$path} - 404 Not Found", array_merge([
            'event_type' => 'http_request',
        ], $metadata));
    }

    /**
     * Track errors
     */
    private function trackError(Request $request, \Exception $e, float $duration, string $requestId): void
    {
        $method = $request->getMethod();
        $path = $request->getPathInfo();

        $metadata = [
            'request_id' => $requestId,
            'path' => $path,
            'query_string' => $request->getQueryString(),
            'duration_ms' => $duration,
            'user_id' => auth()->id(),
            'user_agent' => $request->header('User-Agent'),
            'ip_address' => $request->ip(),
            'referer' => $request->header('Referer'),
            'error_type' => 'exception',
            'exception_class' => get_class($e),
            'exception_message' => $e->getMessage(),
        ];

        // Log error
        Log::error("HTTP {$method} {$path} - Exception", array_merge([
            'event_type' => 'http_request',
        ], $metadata));
    }
}
