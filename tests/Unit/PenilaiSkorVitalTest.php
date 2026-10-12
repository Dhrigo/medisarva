<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Exceptions\PelanggaranKeselamatanException;
use App\Services\Triase\PenilaiSkorVital;
use PHPUnit\Framework\TestCase;

/**
 * Uji perhitungan skor tanda vital di server.
 *
 * GCS memakai rumus universal mata 1-4, verbal 1-5, motorik 1-6. Pemetaan
 * kesadaran diambil dari GcsSeeder aplikasi ini. Ambang EWSS dan PEWSS diambil
 * dari bundel frontend SIMGOS yang dibedah pada analisis.
 */
final class PenilaiSkorVitalTest extends TestCase
{
    private PenilaiSkorVital $penilai;

    protected function setUp(): void
    {
        parent::setUp();

        $this->penilai = new PenilaiSkorVital;
    }

    public function test_gcs_normal_15(): void
    {
        $this->assertSame(15, $this->penilai->gcs(4, 5, 6));
    }

    public function test_gcs_koma_minimum_3(): void
    {
        $this->assertSame(3, $this->penilai->gcs(1, 1, 1));
    }

    public function test_gcs_komponen_di_luar_batas_ditolak(): void
    {
        try {
            $this->penilai->gcs(5, 5, 6);
            $this->fail('Mata 5 harus ditolak.');
        } catch (PelanggaranKeselamatanException $galat) {
            $this->assertStringContainsString('mata', $galat->getMessage());
        }

        try {
            $this->penilai->gcs(4, 0, 6);
            $this->fail('Verbal 0 harus ditolak.');
        } catch (PelanggaranKeselamatanException $galat) {
            $this->assertStringContainsString('verbal', $galat->getMessage());
        }

        try {
            $this->penilai->gcs(4, 5, 7);
            $this->fail('Motorik 7 harus ditolak.');
        } catch (PelanggaranKeselamatanException $galat) {
            $this->assertStringContainsString('motorik', $galat->getMessage());
        }
    }

    public function test_kesadaran_mengikuti_seeder_aplikasi(): void
    {
        $this->assertSame('COMPOS MENTIS', $this->penilai->kesadaran(15));
        $this->assertSame('COMPOS MENTIS', $this->penilai->kesadaran(14));
        $this->assertSame('APATIS', $this->penilai->kesadaran(13));
        $this->assertSame('APATIS', $this->penilai->kesadaran(12));
        $this->assertSame('DELIRIUM', $this->penilai->kesadaran(11));
        $this->assertSame('DELIRIUM', $this->penilai->kesadaran(10));
        $this->assertSame('SOMNOLEN', $this->penilai->kesadaran(9));
        $this->assertSame('SOMNOLEN', $this->penilai->kesadaran(7));
        $this->assertSame('SOPOR', $this->penilai->kesadaran(6));
        $this->assertSame('SOPOR', $this->penilai->kesadaran(5));
        $this->assertSame('SEMI COMA', $this->penilai->kesadaran(4));
        $this->assertSame('KOMA', $this->penilai->kesadaran(3));
    }

    public function test_kesadaran_gcs_di_luar_rentang_ditolak(): void
    {
        try {
            $this->penilai->kesadaran(2);
            $this->fail('GCS 2 harus ditolak.');
        } catch (PelanggaranKeselamatanException $galat) {
            $this->assertStringContainsString('gcs', $galat->getMessage());
        }
    }

    /**
     * Ambang dari bundel frontend SIMGOS: <=1 hijau, <=3 kuning, <=6 oranye,
     * lebih dari 6 merah.
     */
    public function test_interpretasi_ewss_mengikuti_ambang_terdokumentasi(): void
    {
        $this->assertSame(['label' => 'Normal', 'warna' => 'hijau'], $this->penilai->interpretasiEwss(1));
        $this->assertSame(['label' => 'Normal', 'warna' => 'hijau'], $this->penilai->interpretasiEwss(0));
        $this->assertSame(['label' => 'Rendah', 'warna' => 'kuning'], $this->penilai->interpretasiEwss(2));
        $this->assertSame(['label' => 'Rendah', 'warna' => 'kuning'], $this->penilai->interpretasiEwss(3));
        $this->assertSame(['label' => 'Sedang', 'warna' => 'oranye'], $this->penilai->interpretasiEwss(4));
        $this->assertSame(['label' => 'Sedang', 'warna' => 'oranye'], $this->penilai->interpretasiEwss(6));
        $this->assertSame(['label' => 'Tinggi', 'warna' => 'merah'], $this->penilai->interpretasiEwss(7));
        $this->assertSame(['label' => 'Tinggi', 'warna' => 'merah'], $this->penilai->interpretasiEwss(8));
    }

    /**
     * Ambang PEWSS dari bundel frontend: <=2 hijau, <=5 kuning, 6 oranye,
     * lebih dari 6 merah.
     */
    public function test_interpretasi_pewss_mengikuti_ambang_terdokumentasi(): void
    {
        $this->assertSame(['label' => 'Normal', 'warna' => 'hijau'], $this->penilai->interpretasiPewss(2));
        $this->assertSame(['label' => 'Normal', 'warna' => 'hijau'], $this->penilai->interpretasiPewss(0));
        $this->assertSame(['label' => 'Rendah', 'warna' => 'kuning'], $this->penilai->interpretasiPewss(3));
        $this->assertSame(['label' => 'Rendah', 'warna' => 'kuning'], $this->penilai->interpretasiPewss(5));
        $this->assertSame(['label' => 'Sedang', 'warna' => 'oranye'], $this->penilai->interpretasiPewss(6));
        $this->assertSame(['label' => 'Tinggi', 'warna' => 'merah'], $this->penilai->interpretasiPewss(7));
    }

    public function test_interpretasi_mengutamakan_pewss_bila_terisi(): void
    {
        $hasil = $this->penilai->interpretasi(3, 6);

        $this->assertSame('pewss', $hasil['yang_dipakai']);
        $this->assertSame('Sedang', $hasil['label']);
    }

    public function test_interpretasi_pakai_ewss_bila_pewss_nol(): void
    {
        $hasil = $this->penilai->interpretasi(4, 0);

        $this->assertSame('ewss', $hasil['yang_dipakai']);
        $this->assertSame('Sedang', $hasil['label']);
    }

    public function test_skor_di_luar_rentang_ditolak(): void
    {
        try {
            $this->penilai->interpretasiEwss(9);
            $this->fail('EWSS 9 harus ditolak.');
        } catch (PelanggaranKeselamatanException $galat) {
            $this->assertStringContainsString('ewss', $galat->getMessage());
        }
    }

    public function test_pewss_di_luar_rentang_ditolak(): void
    {
        try {
            $this->penilai->interpretasiPewss(9);
            $this->fail('PEWSS 9 harus ditolak.');
        } catch (PelanggaranKeselamatanException $galat) {
            $this->assertStringContainsString('pewss', $galat->getMessage());
        }
    }
}
