<?php

namespace App\Exceptions;

use App\Services\ObservabilityService;
use Illuminate\Foundation\Exceptions\Handler as BaseExceptionHandler;
use Illuminate\Support\Facades\Log;
use Throwable;

class ExceptionHandler extends BaseExceptionHandler
{
    /**
     * The list of the inputs that are never flashed for validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     */
    public function register(): void
    {
        $this->reportable(function (Throwable $e) {
            // Track the exception
            if (config('signoz.error_tracking.enabled')) {
                try {
                    ObservabilityService::trackError($e, [
                        'exception_type' => 'reportable',
                    ]);
                } catch (\Exception $trackingError) {
                    Log::error('Error tracking exception', [
                        'error' => $trackingError->getMessage(),
                    ]);
                }
            }
        });

        $this->renderable(function (Throwable $e, $request) {
            // Track rendered exceptions
            if (config('signoz.error_tracking.enabled')) {
                try {
                    ObservabilityService::trackError($e, [
                        'exception_type' => 'renderable',
                    ]);
                } catch (\Exception $trackingError) {
                    Log::error('Error tracking renderable exception', [
                        'error' => $trackingError->getMessage(),
                    ]);
                }
            }
        });
    }
}
