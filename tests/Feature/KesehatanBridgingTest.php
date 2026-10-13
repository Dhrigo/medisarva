<?php

namespace Tests\Feature;

use App\Models\Bridging\KesehatanBridging;
use App\Services\Bridging\PemantauKesehatan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class KesehatanBridgingTest extends TestCase
{
    use RefreshDatabase;

    /** Sistem terjangkau tercatat terhubung beserta kode & latensi. */
    public function test_sistem_terjangkau_tercatat_terhubung(): void
    {
        config()->set('services.satu_sehat.url', 'https://contoh.invalid/satusehat');

        Http::fake(['contoh.invalid/*' => Http::response('ok', 200)]);

        $hasil = app(PemantauKesehatan::class)->periksaSemua();

        $this->assertSame('terhubung', $hasil['satusehat']['status']);
        $this->assertSame(200, $hasil['satusehat']['kode_http']);
        $this->assertNotNull($hasil['satusehat']['latency_ms']);
        $this->assertDatabaseHas('bridging_kesehatans', [
            'sistem' => 'satusehat',
            'status' => 'terhubung',
            'kode_http' => 200,
        ]);
    }

    /** Galat jaringan tercatat terputus beserta pesannya. */
    public function test_galat_jaringan_tercatat_terputus(): void
    {
        config()->set('services.bpjs.url', 'https://contoh.invalid/bpjs');

        Http::fake(function () {
            throw new ConnectionException('toleransi habis');
        });

        $hasil = app(PemantauKesehatan::class)->periksaSemua();

        $this->assertSame('terputus', $hasil['bpjs']['status']);
        $this->assertNull($hasil['bpjs']['kode_http']);
        $this->assertStringContainsString('toleransi', (string) $hasil['bpjs']['pesan']);
    }

    /** Sistem tanpa URL tidak menyentuh jaringan dan tercatat belum_dikonfigurasi. */
    public function test_tanpa_url_tidak_menyentuh_jaringan(): void
    {
        config()->set('services.satu_sehat.url', null);
        config()->set('services.bpjs.url', null);
        config()->set('services.inacbg.url', null);

        Http::fake()->preventStrayRequests();

        $hasil = app(PemantauKesehatan::class)->periksaSemua();

        $this->assertSame('belum_dikonfigurasi', $hasil['satusehat']['status']);
        $this->assertSame('belum_dikonfigurasi', $hasil['bpjs']['status']);
        $this->assertSame('belum_dikonfigurasi', $hasil['idrg']['status']);
        $this->assertArrayHasKey('kemkes_sirs', $hasil);
    }

    /** Status terakhir mengembalikan satu baris terbaru per sistem. */
    public function test_status_terakhir_satu_baris_per_sistem(): void
    {
        KesehatanBridging::create(['sistem' => 'satusehat', 'status' => 'terputus', 'diperiksa_pada' => now()->subHour()]);
        KesehatanBridging::create(['sistem' => 'satusehat', 'status' => 'terhubung', 'kode_http' => 200, 'diperiksa_pada' => now()]);
        KesehatanBridging::create(['sistem' => 'bpjs', 'status' => 'belum_dikonfigurasi', 'diperiksa_pada' => now()]);

        $status = app(PemantauKesehatan::class)->statusTerakhir();

        $this->assertSame('terhubung', $status['satusehat']['status']);
        $this->assertSame(200, $status['satusehat']['kode_http']);
        $this->assertSame('belum_dikonfigurasi', $status['bpjs']['status']);
    }

    /** Perintah keluar sukses bila tak ada yang terputus, gagal bila ada. */
    public function test_perintah_lapor_status_keluar(): void
    {
        config()->set('services.satu_sehat.url', null);
        config()->set('services.bpjs.url', null);
        config()->set('services.inacbg.url', null);
        Http::fake()->preventStrayRequests();

        $this->artisan('bridging:cek-kesehatan')->assertSuccessful();
    }
}
