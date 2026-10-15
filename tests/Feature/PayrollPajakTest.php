<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Module\Payroll\Periode;
use App\Models\User;
use App\Services\Payroll\KalkulatorPph21;
use App\Services\Payroll\LayananPayroll;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

/**
 * Uji PPh 21 payroll metode progresif tahunan disetahunkan
 * (UU HPP Pasal 17: 5% | 15% | 25% | 30% | 35%).
 *
 * Mencakup penghasilan di bawah PTKP (pajak nol), lapisan pertama,
 * lintas lapisan, denda tanpa NPWP (+20%), status PTKP tak dikenal,
 * serta penyimpanan pph21 dan gaji bersih pada pegajian.
 */
final class PayrollPajakTest extends TestCase
{
    use RefreshDatabase;

    private KalkulatorPph21 $kalkulator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->kalkulator = new KalkulatorPph21;
    }

    public function test_bruto_di_bawah_ptkp_tidak_kena_pajak(): void
    {
        $hasil = $this->kalkulator->hitungBulanan(4000000.0, 'TK/0');

        $this->assertSame(0, $hasil['pkp_setahun']);
        $this->assertSame(0.0, $hasil['pph21_sebulan']);
    }

    public function test_lapisan_pertama_lima_persen(): void
    {
        // Bruto 10jt: biaya jabatan 500rb, neto 9,5jt x 12 = 114jt,
        // PKP = 60jt, pajak = 5% x 60jt = 3jt setahun = 250rb sebulan.
        $hasil = $this->kalkulator->hitungBulanan(10000000.0, 'TK/0');

        $this->assertSame(60000000, $hasil['pkp_setahun']);
        $this->assertSame(250000.0, $hasil['pph21_sebulan']);
    }

    public function test_lintas_lapisan_progresif(): void
    {
        // Bruto 30jt: neto 29,5jt x 12 = 354jt, PKP = 300jt.
        // Pajak = 3jt + 28,5jt + 12,5jt = 44jt setahun.
        $hasil = $this->kalkulator->hitungBulanan(30000000.0, 'TK/0');

        $this->assertSame(300000000, $hasil['pkp_setahun']);
        $this->assertEqualsWithDelta(3666666.67, $hasil['pph21_sebulan'], 0.01);
    }

    public function test_tanpa_npwp_denda_dua_puluh_persen(): void
    {
        $hasil = $this->kalkulator->hitungBulanan(10000000.0, 'TK/0', 0.0, false);

        $this->assertSame(300000.0, $hasil['pph21_sebulan']);
    }

    public function test_status_ptkp_tak_dikenal_ditolak(): void
    {
        $this->expectException(RuntimeException::class);

        $this->kalkulator->hitungBulanan(10000000.0, 'TK/9');
    }

    public function test_pegajian_menyimpan_pph21_dan_gaji_bersih(): void
    {
        $layanan = app(LayananPayroll::class);
        $periode = Periode::create(['periode' => '2026-09-01']);
        $user = User::factory()->create();

        $gaji = $layanan->hitungPegajian($periode, $user, 10000000.0, 0.0, 500000.0, null, 'TK/0', true, 0.0, 'progresif');

        $this->assertSame(250000.0, (float) $gaji->pph21);
        $this->assertSame(10000000.0, (float) $gaji->bruto);
        $this->assertSame('TK/0', $gaji->status_ptkp);
        $this->assertSame('progresif', $gaji->metode_pph);
        $this->assertSame(9500000.0, (float) $gaji->jumlah_final);
        $this->assertSame(9250000.0, (float) $gaji->jumlah_bersih);
        $this->assertDatabaseHas('pegajian_gajis', [
            'nomor' => $gaji->nomor,
            'pph21' => 250000,
        ]);
    }

    public function test_ter_kategori_sesuai_ptkp(): void
    {
        $this->assertSame('A', KalkulatorPph21::kategoriTer('TK/0'));
        $this->assertSame('A', KalkulatorPph21::kategoriTer('TK/1'));
        $this->assertSame('A', KalkulatorPph21::kategoriTer('K/0'));
        $this->assertSame('B', KalkulatorPph21::kategoriTer('TK/2'));
        $this->assertSame('B', KalkulatorPph21::kategoriTer('K/2'));
        $this->assertSame('C', KalkulatorPph21::kategoriTer('K/3'));
    }

    public function test_ter_contoh_resmi_djp(): void
    {
        // Leaflet DJP: bruto 10jt K/0 (TER A) -> 2% = 200rb.
        $sepuluh = $this->kalkulator->hitungTerBulanan(10000000.0, 'K/0');

        $this->assertSame('A', $sepuluh['kategori']);
        $this->assertSame(0.02, $sepuluh['tarif']);
        $this->assertSame(200000.0, $sepuluh['pph21']);

        // Leaflet DJP: bruto 15jt K/0 (TER A) -> 6% = 900rb.
        $limaBelas = $this->kalkulator->hitungTerBulanan(15000000.0, 'K/0');

        $this->assertSame(0.06, $limaBelas['tarif']);
        $this->assertSame(900000.0, $limaBelas['pph21']);
    }

    public function test_ter_nol_di_bawah_batas(): void
    {
        $this->assertSame(0.0, $this->kalkulator->hitungTerBulanan(5000000.0, 'TK/0')['pph21']);
        $this->assertSame(0.0, $this->kalkulator->hitungTerBulanan(6200000.0, 'TK/2')['pph21']);
    }

    public function test_ter_kategori_b_dan_denda_npwp(): void
    {
        // Bruto 12jt TK/2 (TER B, lapis 11,6-12,6jt) -> 3% = 360rb.
        $hasil = $this->kalkulator->hitungTerBulanan(12000000.0, 'TK/2');

        $this->assertSame('B', $hasil['kategori']);
        $this->assertSame(360000.0, $hasil['pph21']);

        $tanpaNpwp = $this->kalkulator->hitungTerBulanan(10000000.0, 'TK/0', false);

        $this->assertSame(240000.0, $tanpaNpwp['pph21']);
    }

    public function test_ter_batas_lapisan_inklusif(): void
    {
        // Tepat di batas atas tetap memakai tarif lapisannya.
        $tepat = $this->kalkulator->hitungTerBulanan(5400000.0, 'TK/0');

        $this->assertSame(0.0, $tepat['pph21']);

        $lewat = $this->kalkulator->hitungTerBulanan(5400001.0, 'TK/0');

        $this->assertSame(0.0025, $lewat['tarif']);
    }

    public function test_pegajian_bawaan_memakai_ter(): void
    {
        $layanan = app(LayananPayroll::class);
        $periode = Periode::create(['periode' => '2026-10-01']);
        $user = User::factory()->create();

        $gaji = $layanan->hitungPegajian($periode, $user, 10000000.0);

        $this->assertSame('ter', $gaji->metode_pph);
        $this->assertSame(200000.0, (float) $gaji->pph21);
        $this->assertSame(9800000.0, (float) $gaji->jumlah_bersih);
    }

    public function test_pegajian_metode_tak_dikenal_ditolak(): void
    {
        $layanan = app(LayananPayroll::class);
        $periode = Periode::create(['periode' => '2026-11-01']);
        $user = User::factory()->create();

        $this->expectException(RuntimeException::class);

        $layanan->hitungPegajian($periode, $user, 10000000.0, 0.0, 0.0, null, 'TK/0', true, 0.0, 'acak');
    }

    public function test_hitung_setahun_progresif_atas_total(): void
    {
        // Bruto 120jt: biaya jabatan 6jt, neto 114jt, PKP 60jt -> 3jt.
        $hasil = $this->kalkulator->hitungSetahun(120000000.0, 'TK/0');

        $this->assertSame(60000000, $hasil['pkp']);
        $this->assertSame(3000000.0, $hasil['pph21_setahun']);
    }

    public function test_rekonsiliasi_dua_belas_bulan_kurang_bayar(): void
    {
        $layanan = app(LayananPayroll::class);
        $user = User::factory()->create();

        foreach (range(1, 12) as $bulan) {
            $periode = Periode::create(['periode' => sprintf('2026-%02d-01', $bulan)]);
            $layanan->hitungPegajian($periode, $user, 10000000.0);
        }

        $hasil = $layanan->rekonsiliasi($user, 2026);

        $this->assertSame(12, $hasil['bulan']);
        $this->assertSame(120000000.0, $hasil['bruto_setahun']);
        $this->assertSame(2400000.0, $hasil['sudah_dipotong']);
        $this->assertSame(3000000.0, $hasil['pph21_setahun']);
        $this->assertSame(600000.0, $hasil['selisih']);
    }

    public function test_rekonsiliasi_tanpa_baris_ditolak(): void
    {
        $this->expectException(RuntimeException::class);

        app(LayananPayroll::class)->rekonsiliasi(User::factory()->create(), 2026);
    }
}
