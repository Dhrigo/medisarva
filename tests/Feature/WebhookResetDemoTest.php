<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class WebhookResetDemoTest extends TestCase
{
    /** Token salah atau konfigurasi kosong: ditolak 403. */
    public function test_ditolak_bila_token_salah(): void
    {
        config()->set(['app.demo' => true, 'app.demo_reset_token' => 'rahasia-demo']);

        $this->post('/demo/reset-webhook', [], ['X-Demo-Token' => 'token-asal'])
            ->assertStatus(403)
            ->assertJsonPath('pesan', 'Tolak: token demo salah atau belum diset.');
    }

    /** Saklar demo mati: meski token benar, webhook tetap menolak. */
    public function test_ditolak_bila_saklar_demo_mati(): void
    {
        config()->set(['app.demo' => false, 'app.demo_reset_token' => 'rahasia-demo']);

        $this->post('/demo/reset-webhook', [], ['X-Demo-Token' => 'rahasia-demo'])
            ->assertStatus(403)
            ->assertJsonPath('pesan', 'Tolak: saklar demo (APP_DEMO) tidak aktif.');
    }

    /** Konfigurasi token kosong: webhook dimatikan walaupun client mengirim apa pun. */
    public function test_ditolak_bila_token_konfigurasi_kosong(): void
    {
        config()->set(['app.demo' => true, 'app.demo_reset_token' => '']);

        $this->post('/demo/reset-webhook')
            ->assertStatus(403);
    }

    /** Token sah + demo aktif: demo:reset dipanggil sekali dan membalas 200. */
    public function test_sukses_memanggil_reset(): void
    {
        config()->set(['app.demo' => true, 'app.demo_reset_token' => 'rahasia-demo']);

        Artisan::shouldReceive('call')
            ->once()
            ->with('demo:reset', ['--force' => true])
            ->andReturn(0);

        $this->post('/demo/reset-webhook', [], ['X-Demo-Token' => 'rahasia-demo'])
            ->assertStatus(200)
            ->assertJsonPath('pesan', 'Demo direset.')
            ->assertJsonPath('kode_keluar', 0);
    }
}
