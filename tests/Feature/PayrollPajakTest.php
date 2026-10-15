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

        $gaji = $layanan->hitungPegajian($periode, $user, 10000000.0, 0.0, 500000.0);

        $this->assertSame(250000.0, (float) $gaji->pph21);
        $this->assertSame(10000000.0, (float) $gaji->bruto);
        $this->assertSame('TK/0', $gaji->status_ptkp);
        $this->assertSame(9500000.0, (float) $gaji->jumlah_final);
        $this->assertSame(9250000.0, (float) $gaji->jumlah_bersih);
        $this->assertDatabaseHas('pegajian_gajis', [
            'nomor' => $gaji->nomor,
            'pph21' => 250000,
        ]);
    }
}
