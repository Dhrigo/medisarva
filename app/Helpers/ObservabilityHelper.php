<?php

use App\Services\ObservabilityService;

/**
 * Observability Helper Functions
 *
 * Provides convenient global functions for tracking events and metrics.
 *
 * File ini dimuat lewat composer "autoload.files", jadi deklarasi namespace
 * sengaja dihilangkan agar fungsi-fungsinya masuk ke global namespace - itulah
 * yang Expectations semua pemanggil (MetricsController, MetricsService,
 * TrackableController, dll).
 */
if (! function_exists('track_event')) {
    /**
     * Track a custom event
     */
    function track_event(string $eventName, array $attributes = [], string $level = 'info'): void
    {
        ObservabilityService::trackEvent($eventName, $attributes, $level);
    }
}

if (! function_exists('track_user_action')) {
    /**
     * Track a user action
     */
    function track_user_action(string $action, array $data = []): void
    {
        ObservabilityService::trackUserAction($action, $data);
    }
}

if (! function_exists('track_business_event')) {
    /**
     * Track a business event
     */
    function track_business_event(string $eventName, array $data = []): void
    {
        ObservabilityService::trackBusinessEvent($eventName, $data);
    }
}

if (! function_exists('track_patient_event')) {
    /**
     * Track a patient-related event
     */
    function track_patient_event(string $eventType, int $patientId, array $data = []): void
    {
        ObservabilityService::trackPatientEvent($eventType, $patientId, $data);
    }
}

if (! function_exists('track_registration_event')) {
    /**
     * Track a registration event
     */
    function track_registration_event(string $eventType, int $registrationId, array $data = []): void
    {
        ObservabilityService::trackRegistrationEvent($eventType, $registrationId, $data);
    }
}

if (! function_exists('track_appointment_event')) {
    /**
     * Track an appointment event
     */
    function track_appointment_event(string $eventType, int $appointmentId, array $data = []): void
    {
        ObservabilityService::trackAppointmentEvent($eventType, $appointmentId, $data);
    }
}

if (! function_exists('track_medical_record_event')) {
    /**
     * Track a medical record event
     */
    function track_medical_record_event(string $eventType, int $recordId, array $data = []): void
    {
        ObservabilityService::trackMedicalRecordEvent($eventType, $recordId, $data);
    }
}

if (! function_exists('track_api_call')) {
    /**
     * Track an API call
     */
    function track_api_call(string $method, string $endpoint, int $statusCode, float $duration, array $metadata = []): void
    {
        ObservabilityService::trackApiCall($method, $endpoint, $statusCode, $duration, $metadata);
    }
}

if (! function_exists('track_error')) {
    /**
     * Track an error/exception
     */
    function track_error(Throwable $exception, array $context = []): void
    {
        ObservabilityService::trackError($exception, $context);
    }
}

if (! function_exists('track_slow_operation')) {
    /**
     * Track a slow operation
     */
    function track_slow_operation(string $operationName, float $duration, float $threshold, array $metadata = []): void
    {
        ObservabilityService::trackSlowOperation($operationName, $duration, $threshold, $metadata);
    }
}

if (! function_exists('track_metric')) {
    /**
     * Track a business metric
     */
    function track_metric(string $metricName, float $value, array $tags = []): void
    {
        ObservabilityService::trackMetric($metricName, $value, $tags);
    }
}

if (! function_exists('start_timer')) {
    /**
     * Start a timer for performance tracking
     */
    function start_timer(): float
    {
        return ObservabilityService::startTimer();
    }
}

if (! function_exists('get_elapsed_ms')) {
    /**
     * Get elapsed time in milliseconds
     */
    function get_elapsed_ms(float $startTime): float
    {
        return ObservabilityService::getElapsedMs($startTime);
    }
}

if (! function_exists('track_cache_operation')) {
    /**
     * Track a cache operation
     */
    function track_cache_operation(string $operation, string $key, bool $hit, float $duration = 0): void
    {
        ObservabilityService::trackCacheOperation($operation, $key, $hit, $duration);
    }
}

if (! function_exists('track_database_query')) {
    /**
     * Track a database query
     */
    function track_database_query(string $query, float $duration, array $bindings = []): void
    {
        ObservabilityService::trackDatabaseQuery($query, $duration, $bindings);
    }
}

if (! function_exists('track_redis_command')) {
    /**
     * Track a Redis command
     */
    function track_redis_command(string $command, float $duration, array $args = []): void
    {
        ObservabilityService::trackRedisCommand($command, $duration, $args);
    }
}

if (! function_exists('track_queue_job')) {
    /**
     * Track a queue job
     */
    function track_queue_job(string $jobName, string $status, float $duration, array $metadata = []): void
    {
        ObservabilityService::trackQueueJob($jobName, $status, $duration, $metadata);
    }
}

if (! function_exists('track_outgoing_request')) {
    /**
     * Track an outgoing HTTP request (e.g., to external API like BPJS)
     *
     * Usage:
     * $start = start_timer();
     * $response = Http::post('https://bpjs-api.com/api/data', $data);
     * track_outgoing_request('POST', 'https://bpjs-api.com/api/data',
     *     $response->status(), get_elapsed_ms($start),
     *     ['service' => 'bpjs', 'endpoint' => 'data']
     * );
     */
    function track_outgoing_request(
        string $method,
        string $url,
        int $statusCode,
        float $duration,
        array $metadata = [],
        ?array $requestBody = null,
        ?array $responseBody = null
    ): void {
        $data = [
            'method' => $method,
            'url' => $url,
            'status_code' => $statusCode,
            'duration_ms' => $duration,
            'success' => $statusCode >= 200 && $statusCode < 300,
            ...$metadata,
        ];

        // Add request body if provided (filtered)
        if ($requestBody !== null) {
            $data['request_body'] = filter_sensitive_data($requestBody);
        }

        // Add response body if provided (filtered)
        if ($responseBody !== null) {
            $data['response_body'] = filter_sensitive_data($responseBody);
        }

        ObservabilityService::trackEvent('http.outgoing_request', $data,
            $statusCode >= 200 && $statusCode < 300 ? 'info' : 'warning');
    }
}

if (! function_exists('filter_sensitive_data')) {
    /**
     * Filter sensitive data from arrays
     * Masks sensitive values while showing first 3 and last 3 characters
     *
     * Examples:
     * - NIK: 123456789012345 → 123***345
     * - Token: abc123def456ghi789 → abc***789
     * - Password: secret123 → sec***123
     */
    function filter_sensitive_data(array $data, int $depth = 0): array
    {
        if ($depth > 5) {
            return $data; // Prevent infinite recursion
        }

        // Keys that should show first 3 and last 3 chars
        $partialMaskKeys = [
            'token', 'api_key', 'apikey', 'access_token', 'refresh_token',
            'ssn', 'sin', 'tax_id',
        ];

        // Keys that should NOT be masked (shown fully)
        $noMaskKeys = [
            'nik', 'ktp', 'no_ktp', 'nomor_ktp',  // Show NIK/KTP fully for verification
        ];

        // Keys that should be fully masked
        $fullMaskKeys = [
            'password', 'passwd', 'pwd',
            'secret', 'api_secret',
            'authorization', 'auth', 'bearer',
            'credit_card', 'card_number', 'cvv', 'cvc',
            'pin', 'otp',
            'private_key', 'private_secret',
            'session_id', 'session_token',
        ];

        $filtered = [];

        foreach ($data as $key => $value) {
            $lowerKey = strtolower($key);

            // Check if key should NOT be masked (show fully)
            $shouldNotMask = false;
            foreach ($noMaskKeys as $noMaskKey) {
                if (str_contains($lowerKey, $noMaskKey)) {
                    $shouldNotMask = true;
                    break;
                }
            }

            // Check if key needs partial masking (show first 3 and last 3)
            $needsPartialMask = false;
            foreach ($partialMaskKeys as $partialKey) {
                if (str_contains($lowerKey, $partialKey)) {
                    $needsPartialMask = true;
                    break;
                }
            }

            // Check if key needs full masking
            $needsFullMask = false;
            foreach ($fullMaskKeys as $fullKey) {
                if (str_contains($lowerKey, $fullKey)) {
                    $needsFullMask = true;
                    break;
                }
            }

            if ($shouldNotMask) {
                // Don't mask: show value fully (for NIK/KTP verification)
                if (is_array($value)) {
                    $filtered[$key] = filter_sensitive_data($value, $depth + 1);
                } else {
                    $filtered[$key] = $value;
                }
            } elseif ($needsPartialMask && is_string($value)) {
                // Partial mask: show first 3 and last 3 characters
                $filtered[$key] = mask_partial($value);
            } elseif ($needsFullMask && is_string($value)) {
                // Full mask: show only ***MASKED***
                $filtered[$key] = '***MASKED***';
            } elseif (is_array($value)) {
                // Recursively filter nested arrays
                $filtered[$key] = filter_sensitive_data($value, $depth + 1);
            } else {
                $filtered[$key] = $value;
            }
        }

        return $filtered;
    }
}

if (! function_exists('mask_partial')) {
    /**
     * Mask a string showing only first 3 and last 3 characters
     *
     * Examples:
     * - "1234567890" → "123***890"
     * - "abc" → "abc"
     * - "abcd" → "abc***d"
     */
    function mask_partial(string $value): string
    {
        $length = strlen($value);

        // If value is too short, show it as is
        if ($length <= 6) {
            return $value;
        }

        $first3 = substr($value, 0, 3);
        $last3 = substr($value, -3);

        return $first3.'***'.$last3;
    }
}
