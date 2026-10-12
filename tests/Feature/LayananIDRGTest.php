<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Bridging\BridgingLog;
use App\Services\Bridging\EnkripsiIdrg;
use App\Services\Bridging\KlienBridging;
use App\Services\Inacbg\LayananIDRG;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Uji klien iDRG / E-Klaim (vendor grouper).
 *
 * Aturan: payload berangkat sebagai hex <iv::ciphertext> AES-256-CBC;
 * ketika kredensial tak terisi, melempar galat bernama; respons vendor
 * diclek lewat KlienBridging (bridging_logs).
 */
final class LayananIDRGTest extends TestCase
{
    use RefreshDatabase;

    private const KUNCI = '2c9c6e6ea06d9b7b9d3c9b7e2d5f0a8b1c3d4e5f6a7b8c9d0e1f2a3b4c5d6e7f';

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.inacbg', [
            'url' => 'https://eklaim-uji/ws.php',
            'kunci_hex' => self::KUNCI,
        ]);
    }

    public function test_configurasi_kosong_melempar_galat_bernama(): void
    {
        config()->set('services.inacbg.url', '');

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('belum lengkap');

        (new LayananIDRG(new EnkripsiIdrg, new KlienBridging))->kirim('metadata');
    }

    public function test_kunci_bukan_hex_panjang_64_ditolak(): void
    {
        config()->set('services.inacbg.kunci_hex', 'pendek');

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('64 karakter hex');

        (new LayananIDRG(new EnkripsiIdrg, new KlienBridging))->kirim('metadata');
    }

    public function test_payload_berangkat_terenkripsi_dan_respons_direkam(): void
    {
        Http::fake([
            'eklaim-uji/ws.php' => Http::response(['status' => 'ok', 'cn' => 'Q-01-01'], 200),
        ]);

        $hasil = (new LayananIDRG(new EnkripsiIdrg, new KlienBridging))->kirim('metadata', ['cn' => 'IQ-05-00']);

        $this->assertSame(200, $hasil['kode']);
        $this->assertSame('ok', $hasil['isi']['status']);

        $log = BridgingLog::query()->where('sistem', 'idrg')->latest('id')->first();

        $this->assertNotNull($log);
        $payload = (string) $log->request['data'];
        $this->assertMatchesRegularExpression('/^[0-9a-f]+::[0-9a-f]+$/', $payload, 'Payload harus hex iv::cipher.');
        $this->assertStringNotContainsString('IQ-05-00', $payload, 'Plaintext tidak boleh terkeluar di log.');
    }
}
