<?php

namespace App\Providers;

use Illuminate\Support\Facades\Gate;
use Laravel\Telescope\Telescope;
use Laravel\Telescope\TelescopeApplicationServiceProvider;

class TelescopeServiceProvider extends TelescopeApplicationServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Telescope::night();

        $this->hideSensitiveRequestDetails();

        Telescope::filter(function (\Laravel\Telescope\IncomingEntry $entry) {
            if ($entry->type === \Laravel\Telescope\EntryType::REQUEST) {
                $uri = $entry->content['uri'] ?? '';
                if (str_contains($uri, '/monitor/pendaftaran') ||
                    str_contains($uri, '/monitor/perawat') ||
                    str_contains($uri, '/monitor/dokter') ||
                    str_contains($uri, '/monitor/stream') ||
                    str_contains($uri, '/api/antrian/data')) {
                    return false;
                }
            }

            return true;
        });
    }

    /**
     * Prevent sensitive request details from being logged by Telescope.
     */
    protected function hideSensitiveRequestDetails(): void
    {
        if ($this->app->environment('local')) {
            return;
        }

        Telescope::hideRequestParameters(['_token']);

        Telescope::hideRequestHeaders([
            'cookie',
            'x-csrf-token',
            'x-xsrf-token',
        ]);
    }

    /**
     * Register the Telescope gate.
     *
     * This gate determines who can access Telescope in non-local environments.
     */
    protected function gate(): void
    {
        Gate::define('viewTelescope', function ($user) {
            return $this->app->environment('local');
        });
    }
}
