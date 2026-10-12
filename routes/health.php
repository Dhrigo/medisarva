<?php

use App\Http\Controllers\HealthController;
use App\Http\Controllers\MetricsController;
use Illuminate\Support\Facades\Route;

/**
 * Health Check and Metrics Routes
 * These routes are used for monitoring application health and real-time metrics
 */
Route::prefix('api')->group(function () {
    // Health check endpoint
    Route::get('/health', [HealthController::class, 'check'])->name('health.check');

    // Metrics endpoints
    Route::post('/track-frontend-metrics', [MetricsController::class, 'trackFrontendMetrics'])->name('metrics.track-frontend');
    Route::get('/metrics/summary', [MetricsController::class, 'getMetricsSummary'])->name('metrics.summary');
    Route::get('/health/status', [MetricsController::class, 'getHealthStatus'])->name('health.status');
});
