<?php

namespace App\Providers;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;
use OpenTelemetry\Contrib\Otlp\OtlpHttpTransportFactory;
use OpenTelemetry\Contrib\Otlp\SpanExporter;
use OpenTelemetry\SDK\Common\Attribute\Attributes;
use OpenTelemetry\SDK\Resource\ResourceInfo;
use OpenTelemetry\SDK\Resource\ResourceInfoFactory;
use OpenTelemetry\SDK\Trace\SpanProcessor\SimpleSpanProcessor;
use OpenTelemetry\SDK\Trace\TracerProvider;

class OpenTelemetryServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        // Only register if SigNoz is enabled
        if (! config('signoz.enabled')) {
            return;
        }

        $this->registerTracerProvider();
        $this->registerLogChannel();
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // Configuration is loaded automatically from config/signoz.php
    }

    /**
     * Register the OpenTelemetry Tracer Provider
     */
    private function registerTracerProvider(): void
    {
        $this->app->singleton('otel.tracer_provider', function () {
            return $this->createTracerProvider();
        });

        $this->app->singleton('otel.tracer', function ($app) {
            return $app['otel.tracer_provider']->getTracer(
                config('signoz.service_name'),
                config('signoz.attributes.service.version')
            );
        });
    }

    /**
     * Create and configure the Tracer Provider
     */
    private function createTracerProvider(): TracerProvider
    {
        try {
            // Create resource info with proper Attributes
            $resource = ResourceInfoFactory::defaultResource()
                ->merge(ResourceInfo::create(Attributes::create([
                    'service.name' => config('signoz.service_name'),
                    'service.version' => config('signoz.attributes.service.version'),
                    'deployment.environment' => config('signoz.environment'),
                    'service.instance.id' => config('signoz.attributes.service.instance.id'),
                ])));

            // Create OTLP exporter with transport factory
            $endpoint = config('signoz.otlp.endpoint_http').'/v1/traces';
            $transportFactory = new OtlpHttpTransportFactory;
            $transport = $transportFactory->create(
                endpoint: $endpoint,
                contentType: 'application/json',
                timeout: (float) config('signoz.otlp.timeout', 10),
            );
            $exporter = new SpanExporter($transport);

            // Create tracer provider with correct parameter order
            // TracerProvider($spanProcessors, $sampler, $resource, ...)
            $tracerProvider = new TracerProvider(
                spanProcessors: [new SimpleSpanProcessor($exporter)],
                sampler: null,  // Use default sampler
                resource: $resource,
            );

            return $tracerProvider;
        } catch (\Exception $e) {
            // Use error_log instead of Log to avoid infinite loop during initialization
            error_log('Failed to initialize OpenTelemetry Tracer Provider: '.$e->getMessage().' in '.$e->getFile().':'.$e->getLine());

            // Return a no-op tracer provider if initialization fails
            return new TracerProvider;
        }
    }

    /**
     * Register the SigNoz log channel
     */
    private function registerLogChannel(): void
    {
        // This is handled in config/logging.php
        // We just ensure the configuration is properly set up
    }
}
