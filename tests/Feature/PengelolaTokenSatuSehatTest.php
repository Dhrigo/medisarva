<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Bridging\KunciToken;
use App\Services\Bridging\PengelolaTokenSatuSehat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Uji pengelolaan token Satu Sehat.
 *
 * Yang membedakan dari SIMGOS: kedaluwarsa diambil dari respons, bukan
 * hardcode '1h', sehingga token tidak dipakai melewati masa hidupnya.
 */
final class PengelolaTokenSatuSehatTest extends TestCase
{
    use RefreshDatabase;

    private PengelolaTokenSatuSehat $pengelola;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pengelola = new PengelolaTokenSatuSehat;

        config([
            'services.satu_sehat.auth_url' => 'https://api.satusehat/oauth/accesstoken',
            'services.satu_sehat.client_id' => 'klien-uji',
            'services.satu_sehat.client_secret' => 'rahasia-uji',
        ]);
    }

    public function test_token_baru_disimpan_dengan_kedaluwarsa_dari_respons(): void
    {
        Http::fake([
            '*' => Http::response([
                'access_token' => 'token-baru',
                'expires_in' => 3600,
            ]),
        ]);

        $token = $this->pengelola->token();

        $this->assertSame('token-baru', $token);

        $kunci = KunciToken::where('sistem', 'satusehat')->first();

        $this->assertNotNull($kunci->kedaluwarsa);
        $this->assertTrue(
            $kunci->kedaluwarsa->greaterThan(now()->addMinutes(50)),
            'Kedaluwarsa harus dari respons, bukan hardcode.'
        );
    }

    public function test_token_yang_masih_berlaku_dipakai_ulang_tanpa_request(): void
    {
        KunciToken::create([
            'sistem' => 'satusehat',
            'access_token' => 'token-lama-masih-hidup',
            'kedaluwarsa' => now()->addHour(),
        ]);

        $token = $this->pengelola->token();

        $this->assertSame('token-lama-masih-hidup', $token);
        $this->assertSame(1, KunciToken::count(), 'Tidak boleh request baru.');
    }

    public function test_token_kedaluwarsa_diperbarui(): void
    {
        KunciToken::create([
            'sistem' => 'satusehat',
            'access_token' => 'token-mati',
            'kedaluwarsa' => now()->subMinute(),
        ]);

        Http::fake([
            '*' => Http::response([
                'access_token' => 'token-segarp',
                'expires_in' => 3600,
            ]),
        ]);

        $token = $this->pengelola->token();

        $this->assertSame('token-segarp', $token);
    }

    public function test_tanpa_konfigurasi_menolak_bersih(): void
    {
        config(['services.satu_sehat.client_id' => null]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Konfigurasi Satu Sehat');

        $this->pengelola->token();
    }

    public function test_respons_gagal_ditolak(): void
    {
        Http::fake([
            '*' => Http::response([], 401),
        ]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('gagal');

        $this->pengelola->token();
    }

    public function test_respons_tanpa_access_token_menolak(): void
    {
        Http::fake([
            '*' => Http::response(['error' => 'uh'], 200),
        ]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('access_token');

        $this->pengelola->token();
    }

    public function test_margin_30_detik_diterapkan(): void
    {
        Http::fake([
            '*' => Http::response([
                'access_token' => 'token-30',
                'expires_in' => 10,
            ]),
        ]);

        $this->pengelola->token();

        $kunci = KunciToken::where('sistem', 'satusehat')->first();

        // Margin 30 detik diterapkan bila expires_in kurang dari itu.
        $this->assertTrue(
            $kunci->kedaluwarsa->isFuture(),
            'Untuk expires_in sangat pendek, kedaluwarsa harus tetap di depan sekarang.'
        );
        $this->assertLessThanOrEqual(
            30,
            abs(now()->diffInSeconds($kunci->kedaluwarsa)),
            'Selisih antara sekarang dan kedaluwarsa tidak boleh jauh dari margin.'
        );
    }
}
