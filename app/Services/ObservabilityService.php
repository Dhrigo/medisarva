<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

class ObservabilityService
{
    /**
     * Track a custom event
     */
    public static function trackEvent(string $eventName, array $attributes = [], string $level = 'info'): void
    {
        if (! config('signoz.events.track_events')) {
            return;
        }

        Log::log($level, "Event: {$eventName}", array_merge([
            'event_name' => $eventName,
            'event_type' => 'custom_event',
            'timestamp' => now()->toIso8601String(),
        ], $attributes));
    }

    /**
     * Track a user action
     */
    public static function trackUserAction(string $action, array $data = []): void
    {
        self::trackEvent("user.{$action}", array_merge([
            'user_id' => auth()->id(),
            'user_email' => auth()->user()?->email,
        ], $data));
    }

    /**
     * Track a business event (e.g., patient registration, appointment)
     */
    public static function trackBusinessEvent(string $eventName, array $data = []): void
    {
        self::trackEvent("business.{$eventName}", array_merge([
            'user_id' => auth()->id(),
            'timestamp' => now()->toIso8601String(),
        ], $data));
    }

    /**
     * Track an API call
     */
    public static function trackApiCall(string $method, string $endpoint, int $statusCode, float $duration, array $metadata = []): void
    {
        self::trackEvent('api.call', array_merge([
            'method' => $method,
            'endpoint' => $endpoint,
            'status_code' => $statusCode,
            'duration_ms' => $duration,
            'user_id' => auth()->id(),
        ], $metadata), $statusCode >= 400 ? 'warning' : 'info');
    }

    /**
     * Track a database query
     */
    public static function trackDatabaseQuery(string $query, float $duration, array $bindings = []): void
    {
        if (! config('signoz.database.track_queries')) {
            return;
        }

        $level = $duration > config('signoz.database.slow_query_threshold_ms', 1000) ? 'warning' : 'debug';

        Log::log($level, 'Database Query', [
            'query' => $query,
            'duration_ms' => $duration,
            'bindings' => config('signoz.database.capture_query_bindings') ? $bindings : [],
            'event_type' => 'database_query',
        ]);
    }

    /**
     * Track a Redis command
     */
    public static function trackRedisCommand(string $command, float $duration, array $args = []): void
    {
        if (! config('signoz.redis.track_commands')) {
            return;
        }

        $level = $duration > config('signoz.redis.slow_command_threshold_ms', 100) ? 'warning' : 'debug';

        Log::log($level, "Redis Command: {$command}", [
            'command' => $command,
            'duration_ms' => $duration,
            'args' => $args,
            'event_type' => 'redis_command',
        ]);
    }

    /**
     * Track a queue job
     */
    public static function trackQueueJob(string $jobName, string $status, float $duration, array $metadata = []): void
    {
        if (! config('signoz.queue.track_jobs')) {
            return;
        }

        $level = $status === 'failed' ? 'error' : 'info';

        self::trackEvent("queue.job.{$status}", array_merge([
            'job_name' => $jobName,
            'duration_ms' => $duration,
        ], $metadata), $level);
    }

    /**
     * Track an error/exception
     */
    public static function trackError(\Throwable $exception, array $context = []): void
    {
        if (! config('signoz.error_tracking.enabled')) {
            return;
        }

        $data = [
            'exception_class' => get_class($exception),
            'exception_message' => $exception->getMessage(),
            'exception_code' => $exception->getCode(),
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
            'user_id' => auth()->id(),
            'url' => request()->url(),
            'method' => request()->method(),
        ];

        if (config('signoz.error_tracking.capture_stack_trace')) {
            $data['stack_trace'] = $exception->getTraceAsString();
        }

        if (config('signoz.error_tracking.capture_request_body')) {
            $data['request_body'] = request()->all();
        }

        Log::error('Exception: '.$exception->getMessage(), array_merge($data, $context));
    }

    /**
     * Track a slow operation
     */
    public static function trackSlowOperation(string $operationName, float $duration, float $threshold, array $metadata = []): void
    {
        if ($duration > $threshold) {
            self::trackEvent('performance.slow_operation', array_merge([
                'operation_name' => $operationName,
                'duration_ms' => $duration,
                'threshold_ms' => $threshold,
                'exceeded_by_ms' => $duration - $threshold,
            ], $metadata), 'warning');
        }
    }

    /**
     * Track a cache operation
     */
    public static function trackCacheOperation(string $operation, string $key, bool $hit, float $duration = 0): void
    {
        if (! config('signoz.instrumentation.cache')) {
            return;
        }

        Log::debug('Cache Operation', [
            'operation' => $operation,
            'key' => $key,
            'hit' => $hit,
            'duration_ms' => $duration,
            'event_type' => 'cache_operation',
        ]);
    }

    /**
     * Start a timer for performance tracking
     */
    public static function startTimer(): float
    {
        return microtime(true);
    }

    /**
     * Get elapsed time in milliseconds
     */
    public static function getElapsedMs(float $startTime): float
    {
        return (microtime(true) - $startTime) * 1000;
    }

    /**
     * Track a business metric
     */
    public static function trackMetric(string $metricName, float $value, array $tags = []): void
    {
        Log::info("Metric: {$metricName}", array_merge([
            'metric_name' => $metricName,
            'metric_value' => $value,
            'event_type' => 'metric',
        ], $tags));
    }

    /**
     * Track patient-related events
     */
    public static function trackPatientEvent(string $eventType, int $patientId, array $data = []): void
    {
        self::trackBusinessEvent("patient.{$eventType}", array_merge([
            'patient_id' => $patientId,
        ], $data));
    }

    /**
     * Track registration events
     */
    public static function trackRegistrationEvent(string $eventType, int $registrationId, array $data = []): void
    {
        self::trackBusinessEvent("registration.{$eventType}", array_merge([
            'registration_id' => $registrationId,
        ], $data));
    }

    /**
     * Track appointment events
     */
    public static function trackAppointmentEvent(string $eventType, int $appointmentId, array $data = []): void
    {
        self::trackBusinessEvent("appointment.{$eventType}", array_merge([
            'appointment_id' => $appointmentId,
        ], $data));
    }

    /**
     * Track medical record events
     */
    public static function trackMedicalRecordEvent(string $eventType, int $recordId, array $data = []): void
    {
        self::trackBusinessEvent("medical_record.{$eventType}", array_merge([
            'record_id' => $recordId,
        ], $data));
    }
}
