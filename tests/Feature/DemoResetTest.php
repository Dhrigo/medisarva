<?php

namespace Tests\Feature;

use Tests\TestCase;

class DemoResetTest extends TestCase
{
    /** Perintah hanya boleh me-reset pada lingkungan non-produksi (demo). */
    public function test_reset_dilewati_pada_testing(): void
    {
        config()->set('app.demo', true);

        $this->artisan('demo:reset')
            ->expectsOutputToContain('dilewati')
            ->assertExitCode(1);
    }

    /** Saklar demo mati: meski lingkungan diperbolehkan, reset tetap tidak jalan. */
    public function test_reset_dilewati_bila_saklar_mati(): void
    {
        $this->app['env'] = 'local';
        config()->set('app.demo', false);

        $this->artisan('demo:reset')
            ->expectsOutputToContain('APP_DEMO=false')
            ->assertExitCode(0);
    }

    /** Lingkungan produksi bersifat melarang total meski saklar demo menyala. */
    public function test_reset_ditahan_pada_produksi(): void
    {
        $this->app['env'] = 'production';
        config()->set('app.demo', true);

        $this->artisan('demo:reset')
            ->expectsOutputToContain('produksi')
            ->assertExitCode(1);
    }
}
