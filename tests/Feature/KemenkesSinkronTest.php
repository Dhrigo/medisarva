<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Kemkes\KemkesLaporanAntrean;
use App\Models\Kemkes\KemkesSinkron;
use App\Services\Kemkes\LayananPelaporanKemkes;
use App\Services\Kemkes\LayananSinkronSatuSehat;
use App\Services\Kemkes\TransportKemkes;
use App\Services\Kemkes\TransportSatuSehat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Uji antrean bridging Kemenkes (N-70) dengan transport palsu.
 *
 * Aturan yang dipindai dari analisis N-70 dan diperbaiki:
 * 200/201 + 409 -> selesai (dengan ref_id); 400 -> gagal permanen (SIMGOS
 * menganggap selesai — perbaikan Apps); lainnya -> terus menunggu
 * supaya dapat diulang tanpa duplikat (idempoten per kunci lokal).
 */
final class KemenkesSinkronTest extends TestCase
{
    use RefreshDatabase;

    private TransportSatuSehat $transportSatusehat;

    private TransportKemkes $transportKemkes;

    protected function setUp(): void
    {
        parent::setUp();

        $this->transportSatusehat = new class implements TransportSatuSehat
        {
            public int $kode = 201;

            public function kirim(string $resource, array $payload): array
            {
                return ['kod_http' => $this->kode, 'isi' => ['id' => 'ss-'.substr(md5($resource), 0, 6)]];
            }
        };

        $this->transportKemkes = new class implements TransportKemkes
        {
            public int $kode = 200;

            public function kirimLaporan(string $sistem, string $jenis, array $payload): array
            {
                return ['kod_http' => $this->kode, 'isi' => ['status' => 'ok']];
            }
        };
    }

    public function test_antrean_idempoten_tidak_menggandakan_kunci_lokal(): void
    {
        $layanan = new LayananSinkronSatuSehat($this->transportSatusehat);

        $pertama = $layanan->antri('patient', 'pasien:1', ['resourceType' => 'Patient']);
        $kedua = $layanan->antri('patient', 'pasien:1', ['resourceType' => 'Patient']);

        $this->assertSame($pertama->id, $kedua->id);
        $this->assertSame(KemkesSinkron::STATUS_MENUNGGU, $pertama->status_request);
    }

    public function test_kirim_sukses_menyimpan_ref_id_dan_status(): void
    {
        $layanan = new LayananSinkronSatuSehat($this->transportSatusehat);
        $entri = $layanan->antri('patient', 'pasien:2', ['resourceType' => 'Patient']);

        $hasil = $layanan->kirim($entri);

        $this->assertSame(KemkesSinkron::STATUS_SELESAI, $hasil->status_request);
        $this->assertStringStartsWith('ss-', (string) $hasil->ref_id);
        $this->assertSame(201, $hasil->kode_http);
        $this->assertSame(1, $hasil->percobaan);
    }

    public function test_konflik_409_dianggap_selesai(): void
    {
        $transport = new class implements TransportSatuSehat
        {
            public function kirim(string $resource, array $payload): array
            {
                return ['kod_http' => 409, 'isi' => ['id' => 'karya-lain']];
            }
        };

        $layanan = new LayananSinkronSatuSehat($transport);
        $entri = $layanan->antri('encounter', 'kunjungan:9', ['resourceType' => 'Encounter']);

        $hasil = $layanan->kirim($entri);

        $this->assertSame(KemkesSinkron::STATUS_SELESAI, $hasil->status_request);
        $this->assertSame('karya-lain', $hasil->ref_id);
    }

    public function test_400_menjadi_gagal_permanen_bukan_selesai(): void
    {
        $transport = new class implements TransportSatuSehat
        {
            public function kirim(string $resource, array $payload): array
            {
                return ['kod_http' => 400, 'isi' => ['message' => 'NIK tidak valid']];
            }
        };

        $layanan = new LayananSinkronSatuSehat($transport);
        $entri = $layanan->antri('patient', 'pasien:3', ['resourceType' => 'Patient']);

        $hasil = $layanan->kirim($entri);

        $this->assertSame(KemkesSinkron::STATUS_GAGAL_PERMANEN, $hasil->status_request);
        $this->assertSame(0, KemkesSinkron::query()->where('status_request', 'selesai')->count());
    }

    public function test_kode_lain_tetap_menunggu_dan_dapat_diulang(): void
    {
        $transport = new class implements TransportSatuSehat
        {
            public int $kode = 502;

            public function kirim(string $resource, array $payload): array
            {
                return ['kod_http' => $this->kode, 'isi' => []];
            }
        };

        $layanan = new LayananSinkronSatuSehat($transport);
        $entri = $layanan->antri('observation', 'lab:5', ['resourceType' => 'Observation']);

        $hasil = $layanan->kirim($entri);

        $this->assertSame(KemkesSinkron::STATUS_MENUNGGU, $hasil->status_request);
        $this->assertSame(1, $hasil->percobaan);
    }

    public function test_laporan_sirs_terkirim_dan_hanya_sekali(): void
    {
        $layanan = new LayananPelaporanKemkes($this->transportKemkes);

        $laporan = $layanan->daftarkan(
            KemkesLaporanAntrean::SIRS,
            'rl_1_2',
            today()->startOfMonth(),
            today()->endOfMonth(),
            ['pasaran' => 42],
            5,
        );

        $hasil = $layanan->kirim($laporan);

        $this->assertSame('terkirim', $hasil->status_request);
        $this->assertSame(200, $hasil->kode_http);

        $ulang = $layanan->kirim($hasil->fresh());

        $this->assertSame(1, $ulang->fresh()->percobaan, 'Terkirim tidak diulang.');
    }
}
