<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Bridging\BridgingLog;
use App\Services\Bridging\KlienBridging;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Uji klien bridging dan jejak audit.
 *
 * Poin utama: tanpa berjalan jauh, setiap permintaan keluar harus tercatat.
 * Kunci rahasia harus disamarkan karena log boleh dibaca orang lain di tim.
 */
final class KlienBridgingTest extends TestCase
{
    use RefreshDatabase;

    private KlienBridging $klien;

    protected function setUp(): void
    {
        parent::setUp();

        $this->klien = new KlienBridging;
    }

    public function test_post_biasa_tercatat(): void
    {
        Http::fake([
            '*' => Http::response(['status' => 'ok'], 200),
        ]);

        $hasil = $this->klien->kirim('bpjs', 'post', 'https://contoh.eklaim/ws.php', ['claim' => 'x']);

        $this->assertSame(200, $hasil['kode']);
        $this->assertNotNull($hasil['log_id']);

        $log = BridgingLog::first();

        $this->assertSame('bpjs', $log->sistem);
        $this->assertSame('post', $log->metode);
        $this->assertSame(200, $log->kode_http);
        $this->assertNotNull($log->durasi_ms);
        $this->assertSame(['status' => 'ok'], $log->response);
    }

    public function test_get_juga_tercatat(): void
    {
        Http::fake([
            '*' => Http::response(['data' => []], 200),
        ]);

        $hasil = $this->klien->kirim('satusehat', 'get', 'https://api.satusehat/oauth/token');

        $this->assertSame(200, $hasil['kode']);
        $this->assertSame(1, BridgingLog::where('sistem', 'satusehat')->count());
    }

    public function test_header_rahasia_disamarkan_di_log(): void
    {
        Http::fake([
            '*' => Http::response([], 200),
        ]);

        $this->klien->kirim('bpjs', 'post', 'https://bpjs/api', [], [
            'X-Signature' => 'rahasia-tanda-tangan',
            'X-Timestamp' => '1710123456',
            'Accept' => 'application/json',
        ]);

        $log = BridgingLog::first();

        $this->assertSame('*** (rahasia)', $log->headers['X-Signature']);
        $this->assertSame('*** (rahasia)', $log->headers['X-Timestamp']);
        $this->assertSame('application/json', $log->headers['Accept']);
    }

    public function test_galat_juga_tercatat(): void
    {
        Http::fake([
            '*' => Http::response(['message' => 'gagal'], 500),
        ]);

        $hasil = $this->klien->kirim('idrg', 'post', 'https://eklaim/ws.php', []);

        $log = BridgingLog::first();

        $this->assertSame(500, $log->kode_http);
        $this->assertSame(['message' => 'gagal'], $log->response);
    }

    public function test_durasi_tersimpan_agak_wajar(): void
    {
        Http::fake([
            '*' => Http::response([], 200),
        ]);

        $this->klien->kirim('lis', 'get', 'https://lis/hasil');

        $log = BridgingLog::first();

        $this->assertLessThan(1000, $log->durasi_ms);
    }

    public function test_jejak_terakhir_menunjuk_log_sistem_tersebut(): void
    {
        Http::fake([
            '*' => Http::response([], 200),
        ]);

        $this->klien->kirim('bpjs', 'post', 'https://bpjs/a');
        $this->klien->kirim('bpjs', 'post', 'https://bpjs/b');
        $this->klien->kirim('satusehat', 'post', 'https://satusehat/c');

        $terakhir = $this->klien->jejakTerakhir('bpjs');

        $this->assertStringContainsString('/bpjs/b', $terakhir->endpoint);
    }
}
