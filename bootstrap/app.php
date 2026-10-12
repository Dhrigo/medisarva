<?php

use App\Http\Middleware\AutoTrackOperations;
use App\Http\Middleware\EnsureModulAktif;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleCsrfToken;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\Track404Errors;
use App\Http\Middleware\TrackHttpRequests;
use App\Http\Middleware\ValidateApiKey;
use App\Http\Middleware\ValidateGudangUtamaApiKey;
use App\Http\Middleware\ValidateLicenseApiKey;
use App\Services\ObservabilityService;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        $middleware->web(append: [
            Track404Errors::class,
            TrackHttpRequests::class,
            AutoTrackOperations::class,
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);

        // Replace default CSRF middleware with custom one
        $middleware->web(replace: [
            PreventRequestForgery::class => HandleCsrfToken::class,
        ]);

        // Register API middleware aliases
        $middleware->alias([
            'api.key' => ValidateApiKey::class,
            'gudang.api' => ValidateGudangUtamaApiKey::class,
            'license.api' => ValidateLicenseApiKey::class,
            'modul' => EnsureModulAktif::class,
        ]);

        // Beri session + CSRF ke group `api` untuk request first-party (SPA Inertia).
        // Tanpa ini cookie session tidak pernah dibaca di /api/*, sehingga middleware
        // `auth` tidak akan pernah bisa mengautentikasi siapa pun di sana.
        // Request server-to-server (m_jkn, gudang-utama) tidak cocok sebagai stateful
        // sehingga tetap memakai token/API key masing-masing.
        $middleware->statefulApi();
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (NotFoundHttpException $e, $request) {
            // Track 404 error to SigNoz
            try {
                $startTime = ObservabilityService::startTimer();
                $duration = ObservabilityService::getElapsedMs($startTime);
                $requestId = $request->header('X-Request-ID') ?? Str::uuid();

                $metadata = [
                    'request_id' => $requestId,
                    'path' => $request->getPathInfo(),
                    'query_string' => $request->getQueryString(),
                    'method' => $request->getMethod(),
                    'status_code' => 404,
                    'duration_ms' => $duration,
                    'user_id' => auth()->id(),
                    'user_agent' => $request->header('User-Agent'),
                    'ip_address' => $request->ip(),
                    'referer' => $request->header('Referer'),
                    'error_type' => '404_not_found',
                ];

                Log::warning("HTTP {$request->getMethod()} {$request->getPathInfo()} - 404 Not Found", array_merge([
                    'event_type' => 'http_request',
                ], $metadata));
            } catch (Exception $trackingError) {
                // Ignore tracking errors
            }

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Halaman tidak ditemukan.',
                ], 404);
            }

            return Inertia::render('errors/not-found', [
                'title' => 'Halaman Tidak Ditemukan',
                'message' => 'Maaf, halaman yang Anda cari tidak dapat ditemukan.',
            ])->toResponse($request)->setStatusCode(404);
        });
    })->create();
