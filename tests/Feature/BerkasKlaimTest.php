<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Berkas\BerkasKlaim;
use App\Models\Bpjs\Klaim;
use App\Services\Pembayaran\LayananBerkasKlaim;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Uji berkas klaim JKN bulanan.
 *
 * Aturan: hanya klaim berstatus "Klaim" (3) yang dihimpun; berkas
 * idempoten per periode; tanpa klaim tak boleh dikirim; yang sudah
 * dikirim tidak dikirim ulang; diterima hanya dari status dikirim.
 */
final class BerkasKlaimTest extends TestCase
{
    use RefreshDatabase;

    private LayananBerkasKlaim $layanan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->layanan = new LayananBerkasKlaim;
    }

    private function klaim(string $tglSep, int $status, int $jenis = 2): void
    {
        Klaim::create([
            'no_sep' => 'SEP-'.Str::random(10),
            'nama_peserta' => 'Peserta berkas klaim',
            'tgl_sep' => $tglSep,
            'jenis_pelayanan' => (string) $jenis,
            'status' => $status,
        ]);
    }

    public function test_himpun_hanya_klaim_status_tiga(): void
    {
        $this->klaim('2026-10-05', 3);
        $this->klaim('2026-10-11', 1);
        $this->klaim('2026-09-30', 3); // bulan lain tidak masuk.

        $berkas = $this->layanan->himpun(2026, 10, 2);

        $this->assertSame(1, $berkas->jumlah_sep);
        $this->assertSame(1, $berkas->kelengkapan['klaim_belum_final']);
        $this->assertSame(BerkasKlaim::STATUS_TERBUKA, $berkas->status);
    }

    public function test_himpun_idempoten_per_periode(): void
    {
        $this->klaim('2026-10-05', 3);

        $pertama = $this->layanan->himpun(2026, 10, 2);
        $kedua = $this->layanan->himpun(2026, 10, 2);

        $this->assertSame($pertama->id, $kedua->id);
    }

    public function test_berkas_tanpa_klaim_tidak_dapat_dikirim(): void
    {
        $berkas = $this->layanan->himpun(2026, 1, 2);

        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('tanpa klaim');

        $this->layanan->tandaiDikirim($berkas, 1);
    }

    public function test_berkas_sudah_dikirim_tidak_dikirim_ulang(): void
    {
        $this->klaim('2026-10-05', 3);
        $berkas = $this->layanan->himpun(2026, 10, 2);

        $this->layanan->tandaiDikirim($berkas->fresh(), 9);

        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('sudah pernah dikirim');

        $this->layanan->tandaiDikirim($berkas->fresh(), 9);
    }

    public function test_diterima_hanya_dari_status_dikirim(): void
    {
        $this->klaim('2026-10-05', 3);
        $berkas = $this->layanan->himpun(2026, 10, 2);

        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('berstatus dikirim');

        $this->layanan->tandaiDiterima($berkas->fresh());
    }

    public function test_alur_lengkap_hingga_diterima(): void
    {
        $this->klaim('2026-10-05', 3);
        $berkas = $this->layanan->himpun(2026, 10, 2);

        $dikirim = $this->layanan->tandaiDikirim($berkas->fresh(), 7);
        $diterima = $this->layanan->tandaiDiterima($dikirim->fresh());

        $this->assertSame(BerkasKlaim::STATUS_DITERIMA, $diterima->status);
        $this->assertSame(7, $diterima->dikirim_oleh);
        $this->assertNotNull($diterima->dikirim_pada);
    }
}
