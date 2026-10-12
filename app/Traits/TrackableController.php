<?php

namespace App\Traits;

use Illuminate\Http\Request;

/**
 * Trackable Controller Trait
 *
 * Menyediakan methods untuk auto-tracking operasi CRUD
 * Gunakan di controller untuk auto-track semua operasi
 */
trait TrackableController
{
    /**
     * Track create operation
     */
    protected function trackCreate(string $entityType, int $entityId, array $data = []): void
    {
        $this->trackEvent("{$entityType}.created", $entityId, array_merge([
            'action' => 'create',
            'user_id' => auth()->id(),
        ], $data));
    }

    /**
     * Track read operation
     */
    protected function trackRead(string $entityType, int $entityId, array $data = []): void
    {
        $this->trackEvent("{$entityType}.read", $entityId, array_merge([
            'action' => 'read',
            'user_id' => auth()->id(),
        ], $data));
    }

    /**
     * Track update operation
     */
    protected function trackUpdate(string $entityType, int $entityId, array $changes = [], array $data = []): void
    {
        $this->trackEvent("{$entityType}.updated", $entityId, array_merge([
            'action' => 'update',
            'user_id' => auth()->id(),
            'changes' => $changes,
        ], $data));
    }

    /**
     * Track delete operation
     */
    protected function trackDelete(string $entityType, int $entityId, array $data = []): void
    {
        $this->trackEvent("{$entityType}.deleted", $entityId, array_merge([
            'action' => 'delete',
            'user_id' => auth()->id(),
        ], $data));
    }

    /**
     * Track custom operation
     */
    protected function trackOperation(string $entityType, string $operation, int $entityId, array $data = []): void
    {
        $this->trackEvent("{$entityType}.{$operation}", $entityId, array_merge([
            'action' => $operation,
            'user_id' => auth()->id(),
        ], $data));
    }

    /**
     * Track generic event
     */
    private function trackEvent(string $eventName, int $entityId, array $data = []): void
    {
        try {
            if (config('signoz.enabled')) {
                track_event($eventName, array_merge([
                    'entity_id' => $entityId,
                    'timestamp' => now()->toIso8601String(),
                ], $data));
            }
        } catch (\Exception $e) {
            // Silently fail to avoid breaking the request
            \Log::error('Error tracking event', [
                'event' => $eventName,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Track batch operation
     */
    protected function trackBatchOperation(string $entityType, string $operation, int $count, array $data = []): void
    {
        try {
            if (config('signoz.enabled')) {
                track_event("batch.{$entityType}.{$operation}", array_merge([
                    'count' => $count,
                    'user_id' => auth()->id(),
                    'timestamp' => now()->toIso8601String(),
                ], $data));
            }
        } catch (\Exception $e) {
            \Log::error('Error tracking batch operation', [
                'operation' => $operation,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Track with timing
     */
    protected function trackWithTiming(string $entityType, string $operation, int $entityId, callable $callback, array $data = []): mixed
    {
        $start = start_timer();

        try {
            $result = $callback();

            $duration = get_elapsed_ms($start);

            $this->trackOperation($entityType, $operation, $entityId, array_merge([
                'duration_ms' => $duration,
                'status' => 'success',
            ], $data));

            return $result;
        } catch (\Exception $e) {
            $duration = get_elapsed_ms($start);

            $this->trackOperation($entityType, $operation, $entityId, array_merge([
                'duration_ms' => $duration,
                'status' => 'failed',
                'error' => $e->getMessage(),
            ], $data));

            throw $e;
        }
    }
}
