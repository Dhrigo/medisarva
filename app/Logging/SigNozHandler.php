<?php

namespace App\Logging;

use Monolog\Handler\AbstractProcessingHandler;
use Monolog\Level;
use Monolog\LogRecord;

class SigNozHandler extends AbstractProcessingHandler
{
    /**
     * Flag to prevent infinite logging loops
     */
    private static bool $isProcessing = false;

    /**
     * The OTLP HTTP endpoint
     */
    protected string $endpoint;

    /**
     * Service name
     */
    protected string $serviceName;

    /**
     * Constructor
     */
    public function __construct(Level|int $level = Level::Debug)
    {
        parent::__construct($level);

        $this->endpoint = config('signoz.otlp.endpoint_http', 'http://localhost:4318');
        $this->serviceName = config('signoz.service_name', 'laravel-app');
    }

    /**
     * Handle the log record - send immediately without buffering
     */
    protected function write(LogRecord $record): void
    {
        // CRITICAL: Prevent infinite logging loop
        if (self::$isProcessing) {
            return;
        }

        try {
            // Set flag to prevent recursion
            self::$isProcessing = true;

            // Skip if SigNoz is disabled
            if (! config('signoz.enabled', false)) {
                return;
            }

            // Format and send immediately
            $logData = $this->formatRecord($record);
            $this->sendToSigNoz([$logData]);

        } catch (\Exception $e) {
            // Silently fail to avoid infinite loops
            // Use error_log instead of Log to avoid recursion
            @error_log('SigNoz handler error: '.$e->getMessage());
        } finally {
            // Always reset the flag
            self::$isProcessing = false;
        }
    }

    /**
     * Flush is not needed since we send immediately
     */
    public function flush(): void
    {
        // No buffering, so nothing to flush
    }

    /**
     * Format a log record for OTLP
     */
    protected function formatRecord(LogRecord $record): array
    {
        $context = $record->extra;

        // Get the formatted message, fallback to message if empty
        $body = $record->formatted ?? $record->message;
        if (empty($body)) {
            $body = $record->message;
        }
        // Ensure body is a string
        if (! is_string($body)) {
            $body = json_encode($body);
        }

        // Extract file and line from context if available
        $file = $context['file'] ?? null;
        $line = $context['line'] ?? null;

        // Try to get file and line from exception
        if ($record->context['exception'] ?? null) {
            $exception = $record->context['exception'];
            if ($exception instanceof \Throwable) {
                $file = $exception->getFile();
                $line = $exception->getLine();
            }
        }

        // Build attributes safely
        $attributes = [
            'service.name' => $this->serviceName,
            'service.version' => config('signoz.attributes.service.version', '1.0.0'),
            'deployment.environment' => config('signoz.environment', 'local'),
            'logger.name' => $record->channel,
            'log.level' => $record->level->getName(),
        ];

        // Add file and line only if they exist
        if ($file) {
            $attributes['file'] = $file;
        }
        if ($line) {
            $attributes['line'] = (int) $line;
        }

        // Add request context if available
        try {
            if (function_exists('request') && request()) {
                $userId = auth()->id();
                if ($userId) {
                    $attributes['user_id'] = (string) $userId;
                }
                $attributes['request_id'] = request()->header('X-Request-ID') ?? uniqid();
                $attributes['url'] = request()->url();
                $attributes['method'] = request()->method();
                $attributes['ip'] = request()->ip();
            }
        } catch (\Exception $e) {
            // Silently ignore request context errors
        }

        return [
            'timestamp' => $record->datetime->getTimestamp() * 1000000000, // nanoseconds
            'severity_text' => $record->level->getName(),
            'severity_number' => $this->getSeverityNumber($record->level),
            'body' => $body, // Ensure this is always a string
            'attributes' => $attributes,
        ];
    }

    /**
     * Get OTLP severity number
     */
    protected function getSeverityNumber(\Monolog\Level $level): int
    {
        return match ($level->value) {
            \Monolog\Level::Debug->value => 5,
            \Monolog\Level::Info->value => 9,
            \Monolog\Level::Notice->value => 10,
            \Monolog\Level::Warning->value => 13,
            \Monolog\Level::Error->value => 17,
            \Monolog\Level::Critical->value => 18,
            \Monolog\Level::Alert->value => 19,
            \Monolog\Level::Emergency->value => 20,
            default => 0,
        };
    }

    /**
     * Send logs to SigNoz via OTLP HTTP
     */
    protected function sendToSigNoz(array $logs): void
    {
        if (empty($logs)) {
            return;
        }

        $payload = [
            'resourceLogs' => [
                [
                    'resource' => [
                        'attributes' => [
                            [
                                'key' => 'service.name',
                                'value' => ['stringValue' => $this->serviceName],
                            ],
                            [
                                'key' => 'service.version',
                                'value' => ['stringValue' => config('signoz.attributes.service.version', '1.0.0')],
                            ],
                        ],
                    ],
                    'scopeLogs' => [
                        [
                            'scope' => [
                                'name' => 'laravel-logger',
                                'version' => '1.0.0',
                            ],
                            'logRecords' => array_map(function ($log) {
                                return [
                                    'timeUnixNano' => (string) $log['timestamp'],
                                    'severityNumber' => $log['severity_number'],
                                    'severityText' => $log['severity_text'],
                                    'body' => [
                                        'stringValue' => $log['body'],
                                    ],
                                    'attributes' => $this->formatAttributes($log['attributes']),
                                ];
                            }, $logs),
                        ],
                    ],
                ],
            ],
        ];

        try {
            // Send via curl with short timeout (non-blocking)
            $url = $this->endpoint.'/v1/logs';

            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 2); // Short timeout - don't block
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 1);
            curl_setopt($ch, CURLOPT_POST, true);

            $jsonPayload = json_encode($payload);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonPayload);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/json',
            ]);

            $response = @curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $error = curl_error($ch);
            curl_close($ch);

        } catch (\Exception $e) {
            // Silently fail - don't log to avoid recursion
            @error_log('SigNoz send error: '.$e->getMessage());
        }
    }

    /**
     * Format attributes for OTLP
     */
    protected function formatAttributes(array $attributes): array
    {
        $formatted = [];

        foreach ($attributes as $key => $value) {
            if (is_array($value)) {
                $formatted[] = [
                    'key' => $key,
                    'value' => ['arrayValue' => array_map(fn ($v) => ['stringValue' => (string) $v], $value)],
                ];
            } elseif (is_bool($value)) {
                $formatted[] = [
                    'key' => $key,
                    'value' => ['boolValue' => $value],
                ];
            } elseif (is_numeric($value)) {
                $formatted[] = [
                    'key' => $key,
                    'value' => ['doubleValue' => (float) $value],
                ];
            } else {
                $formatted[] = [
                    'key' => $key,
                    'value' => ['stringValue' => (string) $value],
                ];
            }
        }

        return $formatted;
    }
}
