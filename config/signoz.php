<?php

return [
    /*
    |--------------------------------------------------------------------------
    | SigNoz Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for OpenTelemetry and SigNoz integration
    | Supports both local (Telescope) and production (SigNoz) environments
    |
    */

    'enabled' => env('SIGNOZ_ENABLED', env('APP_ENV') === 'production'),

    'service_name' => env('OTEL_SERVICE_NAME', 'laravel-klinik-app'),

    'environment' => env('APP_ENV', 'local'),

    /*
    |--------------------------------------------------------------------------
    | OTLP Exporter Configuration
    |--------------------------------------------------------------------------
    |
    | Configure OTLP endpoints for sending telemetry data
    | Supports both gRPC (4317) and HTTP (4318) protocols
    |
    */

    'otlp' => [
        // Primary endpoint (HTTP/JSON - recommended)
        'endpoint_http' => env('OTEL_EXPORTER_OTLP_ENDPOINT_HTTP', 'http://localhost:4318'),

        // Fallback endpoint (gRPC)
        'endpoint_grpc' => env('OTEL_EXPORTER_OTLP_ENDPOINT_GRPC', 'http://localhost:4317'),

        // Protocol: 'http/json', 'http/protobuf', or 'grpc'
        'protocol' => env('OTEL_EXPORTER_OTLP_PROTOCOL', 'http/json'),

        // Timeout in seconds
        'timeout' => env('OTEL_EXPORTER_OTLP_TIMEOUT', 10),

        // Retry configuration
        'retry' => [
            'enabled' => env('OTEL_EXPORTER_OTLP_RETRY_ENABLED', true),
            'max_retries' => env('OTEL_EXPORTER_OTLP_MAX_RETRIES', 3),
            'initial_delay_ms' => env('OTEL_EXPORTER_OTLP_INITIAL_DELAY_MS', 100),
            'max_delay_ms' => env('OTEL_EXPORTER_OTLP_MAX_DELAY_MS', 1000),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Sampling Configuration
    |--------------------------------------------------------------------------
    |
    | Control what percentage of traces are sampled
    | 1.0 = 100% (sample all), 0.1 = 10%, etc.
    |
    */

    'sampling' => [
        'rate' => env('OTEL_TRACES_SAMPLER_ARG', env('APP_ENV') === 'production' ? 0.5 : 1.0),
    ],

    /*
    |--------------------------------------------------------------------------
    | Instrumentation Configuration
    |--------------------------------------------------------------------------
    |
    | Enable/disable specific instrumentations
    |
    */

    'instrumentation' => [
        'http' => env('OTEL_INSTRUMENTATION_HTTP_ENABLED', true),
        'database' => env('OTEL_INSTRUMENTATION_DATABASE_ENABLED', true),
        'redis' => env('OTEL_INSTRUMENTATION_REDIS_ENABLED', true),
        'queue' => env('OTEL_INSTRUMENTATION_QUEUE_ENABLED', true),
        'cache' => env('OTEL_INSTRUMENTATION_CACHE_ENABLED', true),
        'events' => env('OTEL_INSTRUMENTATION_EVENTS_ENABLED', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Log Configuration
    |--------------------------------------------------------------------------
    |
    | Configure log collection and export
    |
    */

    'logs' => [
        'enabled' => env('OTEL_LOGS_ENABLED', true),
        'exporter' => env('OTEL_LOGS_EXPORTER', 'otlp'),
        'level' => env('OTEL_LOG_LEVEL', 'debug'),
        'include_stack_trace' => env('OTEL_LOGS_INCLUDE_STACK_TRACE', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Metrics Configuration
    |--------------------------------------------------------------------------
    |
    | Configure metrics collection and export
    |
    */

    'metrics' => [
        'enabled' => env('OTEL_METRICS_ENABLED', true),
        'exporter' => env('OTEL_METRICS_EXPORTER', 'otlp'),
        'interval_ms' => env('OTEL_METRICS_INTERVAL_MS', 60000),
    ],

    /*
    |--------------------------------------------------------------------------
    | Traces Configuration
    |--------------------------------------------------------------------------
    |
    | Configure distributed tracing
    |
    */

    'traces' => [
        'enabled' => env('OTEL_TRACES_ENABLED', true),
        'exporter' => env('OTEL_TRACES_EXPORTER', 'otlp'),
        'batch_size' => env('OTEL_TRACES_BATCH_SIZE', 512),
        'schedule_delay_ms' => env('OTEL_TRACES_SCHEDULE_DELAY_MS', 5000),
    ],

    /*
    |--------------------------------------------------------------------------
    | Attributes Configuration
    |--------------------------------------------------------------------------
    |
    | Custom attributes to add to all telemetry data
    |
    */

    'attributes' => [
        'service.version' => env('APP_VERSION', '1.0.0'),
        'deployment.environment' => env('APP_ENV', 'local'),
        'service.instance.id' => env('HOSTNAME', gethostname()),
    ],

    /*
    |--------------------------------------------------------------------------
    | Error Tracking Configuration
    |--------------------------------------------------------------------------
    |
    | Configure error and exception tracking
    |
    */

    'error_tracking' => [
        'enabled' => env('OTEL_ERROR_TRACKING_ENABLED', true),
        'capture_stack_trace' => env('OTEL_ERROR_CAPTURE_STACK_TRACE', true),
        'capture_request_body' => env('OTEL_ERROR_CAPTURE_REQUEST_BODY', false),
        'capture_response_body' => env('OTEL_ERROR_CAPTURE_RESPONSE_BODY', false),
        'sensitive_fields' => [
            'password',
            'token',
            'secret',
            'api_key',
            'authorization',
            'credit_card',
            'ssn',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Database Query Tracking
    |--------------------------------------------------------------------------
    |
    | Configure database query monitoring
    |
    */

    'database' => [
        'track_queries' => env('OTEL_DATABASE_TRACK_QUERIES', true),
        'slow_query_threshold_ms' => env('OTEL_DATABASE_SLOW_QUERY_THRESHOLD_MS', 1000),
        'capture_query_bindings' => env('OTEL_DATABASE_CAPTURE_BINDINGS', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Redis Tracking
    |--------------------------------------------------------------------------
    |
    | Configure Redis command monitoring
    |
    */

    'redis' => [
        'track_commands' => env('OTEL_REDIS_TRACK_COMMANDS', true),
        'slow_command_threshold_ms' => env('OTEL_REDIS_SLOW_COMMAND_THRESHOLD_MS', 100),
    ],

    /*
    |--------------------------------------------------------------------------
    | Queue Tracking
    |--------------------------------------------------------------------------
    |
    | Configure queue job monitoring
    |
    */

    'queue' => [
        'track_jobs' => env('OTEL_QUEUE_TRACK_JOBS', true),
        'track_failed_jobs' => env('OTEL_QUEUE_TRACK_FAILED_JOBS', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Custom Events
    |--------------------------------------------------------------------------
    |
    | Configure custom event tracking
    |
    */

    'events' => [
        'track_events' => env('OTEL_EVENTS_TRACK_EVENTS', true),
        'excluded_events' => [
            // Add event names to exclude from tracking
            'Illuminate\*',
        ],
    ],
];
