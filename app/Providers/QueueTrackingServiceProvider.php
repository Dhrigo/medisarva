<?php

namespace App\Providers;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\ServiceProvider;

/**
 * Service Provider untuk Queue Job Tracking
 *
 * Provider ini mendaftarkan event listeners untuk semua queue jobs
 * dan mengirimnya ke SigNoz untuk monitoring.
 *
 * Queue events yang di-track:
 * - JobProcessing: Ketika job mulai diproses
 * - JobProcessed: Ketika job selesai diproses
 * - JobFailed: Ketika job gagal
 * - JobExceptionOccurred: Ketika exception terjadi di job
 */
class QueueTrackingServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // Jika queue tracking disabled, skip
        if (! config('signoz.instrumentation.queue')) {
            return;
        }

        // Track job processing started
        Queue::before(function ($event) {
            $this->trackJobStarted($event);
        });

        // Track job processing completed
        Queue::after(function ($event) {
            $this->trackJobCompleted($event);
        });

        // Track job failed
        Queue::failing(function ($event) {
            $this->trackJobFailed($event);
        });

        // Track job exception
        Queue::exceptionOccurred(function ($event) {
            $this->trackJobException($event);
        });
    }

    /**
     * Track job started
     */
    private function trackJobStarted($event): void
    {
        try {
            $job = $event->job;
            $jobName = $job->resolveName();

            // Store start time in job for duration calculation
            $job->startTime = microtime(true);

            $metadata = [
                'job_name' => $jobName,
                'status' => 'started',
                'duration_ms' => 0,
                'queue' => $job->getQueue(),
            ];

            Log::debug("Queue Job Started: {$jobName}", array_merge([
                'event_type' => 'queue.job.started',
            ], $metadata));
        } catch (\Exception $e) {
            // Silently ignore tracking errors
        }
    }

    /**
     * Track job completed
     */
    private function trackJobCompleted($event): void
    {
        try {
            $job = $event->job;
            $jobName = $job->resolveName();

            $duration = 0;
            if (isset($job->startTime)) {
                $duration = (microtime(true) - $job->startTime) * 1000;
            }

            $metadata = [
                'job_name' => $jobName,
                'status' => 'completed',
                'duration_ms' => $duration,
                'queue' => $job->getQueue(),
            ];

            Log::info("Queue Job Completed: {$jobName}", array_merge([
                'event_type' => 'queue.job.completed',
            ], $metadata));
        } catch (\Exception $e) {
            // Silently ignore tracking errors
        }
    }

    /**
     * Track job failed
     */
    private function trackJobFailed($event): void
    {
        try {
            $job = $event->job;
            $jobName = $job->resolveName();

            $duration = 0;
            if (isset($job->startTime)) {
                $duration = (microtime(true) - $job->startTime) * 1000;
            }

            $exception = $event->exception;
            $exceptionMessage = $exception ? $exception->getMessage() : 'Unknown error';

            $metadata = [
                'job_name' => $jobName,
                'status' => 'failed',
                'duration_ms' => $duration,
                'queue' => $job->getQueue(),
                'exception_message' => $exceptionMessage,
                'attempts' => $job->attempts(),
            ];

            Log::warning("Queue Job Failed: {$jobName}", array_merge([
                'event_type' => 'queue.job.failed',
            ], $metadata));
        } catch (\Exception $e) {
            // Silently ignore tracking errors
        }
    }

    /**
     * Track job exception
     */
    private function trackJobException($event): void
    {
        try {
            $job = $event->job;
            $jobName = $job->resolveName();
            $exception = $event->exception;

            $duration = 0;
            if (isset($job->startTime)) {
                $duration = (microtime(true) - $job->startTime) * 1000;
            }

            $metadata = [
                'job_name' => $jobName,
                'status' => 'exception',
                'duration_ms' => $duration,
                'queue' => $job->getQueue(),
                'exception_class' => get_class($exception),
                'exception_message' => $exception->getMessage(),
                'exception_file' => $exception->getFile(),
                'exception_line' => $exception->getLine(),
            ];

            Log::error("Queue Job Exception: {$jobName}", array_merge([
                'event_type' => 'queue.job.exception',
            ], $metadata));
        } catch (\Exception $e) {
            // Silently ignore tracking errors
        }
    }
}
