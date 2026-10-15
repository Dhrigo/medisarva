<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Uji endpoint berbagi pasien antar klinik: header X-Sync-Token wajib cocok
 * dengan PASIEN_SYNC_TOKEN bila dikonfigurasi, selain kode klinik.
 */
final class PasienSharedTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        DB::table('web_settings')->insert([
            'kode_klinik' => 'KLINIK-UJI',
            'kode_group_klinik' => 'GRUP-UJI',
        ]);

        putenv('PASIEN_SYNC_TOKEN=token-uji-123');
        $_ENV['PASIEN_SYNC_TOKEN'] = 'token-uji-123';
        $_SERVER['PASIEN_SYNC_TOKEN'] = 'token-uji-123';
    }

    protected function tearDown(): void
    {
        putenv('PASIEN_SYNC_TOKEN');
        unset($_ENV['PASIEN_SYNC_TOKEN'], $_SERVER['PASIEN_SYNC_TOKEN']);

        parent::tearDown();
    }

    public function test_tanpa_token_ditolak(): void
    {
        $this->getJson('/api/pasien/shared?kode_klinik=KLINIK-UJI')
            ->assertForbidden()
            ->assertJsonPath('message', 'Token sinkronisasi tidak valid.');
    }

    public function test_token_salah_ditolak(): void
    {
        $this->getJson('/api/pasien/shared?kode_klinik=KLINIK-UJI', ['X-Sync-Token' => 'salah'])
            ->assertForbidden();
    }

    public function test_token_benar_dan_kode_cocok_diterima(): void
    {
        $this->getJson('/api/pasien/shared?kode_klinik=KLINIK-UJI', ['X-Sync-Token' => 'token-uji-123'])
            ->assertOk();
    }

    public function test_token_benar_tapi_kode_salah_ditolak(): void
    {
        $this->getJson('/api/pasien/shared?kode_klinik=LAIN', ['X-Sync-Token' => 'token-uji-123'])
            ->assertForbidden();
    }
}
