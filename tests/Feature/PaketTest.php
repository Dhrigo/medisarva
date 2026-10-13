<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\Paket\LayananPaket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

/**
 * Uji paket layanan: total otomatis dari detil, penolakan nominal tak sah,
 * batasan distribusi 100 persen, dan nonaktif paket.
 */
final class PaketTest extends TestCase
{
    use RefreshDatabase;

    private LayananPaket $layanan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->layanan = new LayananPaket;
    }

    public function test_paket_dibuat_dengan_total_otomatis_dari_detil(): void
    {
        $paket = $this->layanan->buat(['nama' => 'Paket Persalinan Normal']);

        $this->layanan->tambahDetil($paket, [
            'jenis' => 'tindakan',
            'label' => 'Persalinan normal',
            'qty' => 2,
            'harga' => 1000,
        ]);
        $this->layanan->tambahDetil($paket, [
            'jenis' => 'akomodasi',
            'label' => 'Kamar rawat',
            'qty' => 1,
            'harga' => 500,
        ]);

        $baris = $paket->fresh();

        $this->assertSame(2, $baris->detils()->count());
        $this->assertSame(2500.0, $baris->total, 'Total = (1000 * 2) + (500 * 1) = 2500.');
    }

    public function test_detil_qty_nol_ditolak(): void
    {
        $paket = $this->layanan->buat(['nama' => 'Paket MCU']);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('tidak boleh kosong/negatif');

        $this->layanan->tambahDetil($paket, [
            'jenis' => 'alat',
            'label' => 'Alat terpakai',
            'qty' => 0,
            'harga' => 100,
        ]);
    }

    public function test_distribusi_tidak_boleh_lebihi_seratus_persen(): void
    {
        $paket = $this->layanan->buat(['nama' => 'Paket Bedah']);
        $this->layanan->tambahDistribusi($paket, 'prosedur_bedah', 60);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('melebihi 100 persen');

        $this->layanan->tambahDistribusi($paket, 'kamar', 60, 'SK-001/2026');
    }

    public function test_distribusi_si_menghitung_terderialatan(): void
    {
        $paket = $this->layanan->buat(['nama' => 'Paket Persalinan RGBA']);

        $this->layanan->tambahDistribusi($paket, 'prosedur_bedah', 40);
        $this->layanan->tambahDistribusi($paket, 'obat', 60);

        $this->assertSame(100.0, round((float) $paket->distribusis()->sum('persen'), 2));

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('melebihi 100 persen');

        $this->layanan->tambahDistribusi($paket, 'kamar', 1);
    }

    public function test_paket_nonaktif_menonaktifkan_baris(): void
    {
        $paket = $this->layanan->buat([
            'nama' => 'Paket MCU Silver',
            'aktif' => true,
        ]);
        $this->assertTrue($paket->aktif);

        $this->layanan->nonaktifkan($paket);

        $this->assertFalse($paket->fresh()->aktif);
    }
}
