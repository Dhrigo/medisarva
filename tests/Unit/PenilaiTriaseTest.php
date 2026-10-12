<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Exceptions\PelanggaranKeselamatanException;
use App\Services\Triase\PenilaiTriase;
use PHPUnit\Framework\TestCase;

/**
 * Uji penilaian tingkat triase di server.
 *
 * Ini memperbaiki temuan SIMGOS: tingkat triase bisa diisi tinggi tanpa basis
 * apa pun. Server harus menolak bila tingkat tidak didukung kriteria.
 */
final class PenilaiTriaseTest extends TestCase
{
    private PenilaiTriase $penilai;

    protected function setUp(): void
    {
        parent::setUp();

        $this->penilai = new PenilaiTriase;
    }

    public function test_tanda_vital_normal_tanpa_temuan(): void
    {
        $temuan = $this->penilai->temuanDariTanda([
            'sistolik' => 120,
            'frek_nafas' => 16,
            'frek_nadi' => 80,
            'saturasi' => 98,
        ]);

        $this->assertSame([], $temuan);
        $this->assertNull($this->penilai->tingkatTersarankan([
            'sistolik' => 120,
            'frek_nafas' => 16,
            'frek_nadi' => 80,
            'saturasi' => 98,
        ]));
    }

    public function test_sistolik_rendah_terdeteksi(): void
    {
        $temuan = $this->penilai->temuanDariTanda(['sistolik' => 70]);

        $this->assertSame(['tekanan darah sistolik di bawah 80 mmhg'], $temuan);
    }

    public function test_sistolik_tinggi_terdeteksi(): void
    {
        $temuan = $this->penilai->temuanDariTanda(['sistolik' => 200]);

        $this->assertSame(['tekanan darah sistolik di atas 180 mmhg'], $temuan);
    }

    public function test_sistolik_80_tidak_termasuk_rendah(): void
    {
        // Tepat 80 adalah batas bawah emergency; harus tidak dianggap di bawah 80.
        $temuan = $this->penilai->temuanDariTanda(['sistolik' => 80]);

        $this->assertSame([], $temuan);
    }

    public function test_frek_nafas_gasing_terdeteksi(): void
    {
        $temuan = $this->penilai->temuanDariTanda(['frek_nafas' => 10]);

        $this->assertSame(['frek napas di bawah 12 per menit'], $temuan);
    }

    public function test_frek_nafas_24_sampai_31_terdeteksi(): void
    {
        $temuan = $this->penilai->temuanDariTanda(['frek_nafas' => 26]);

        $this->assertSame(['frek napas 24 sampai 31 per menit'], $temuan);
    }

    public function test_frek_nadi_rendah_terdeteksi(): void
    {
        $temuan = $this->penilai->temuanDariTanda(['frek_nadi' => 40]);

        $this->assertSame(['frek nadi di bawah 50 per menit'], $temuan);
    }

    public function test_saturasi_rendah_terdeteksi(): void
    {
        $temuan = $this->penilai->temuanDariTanda(['saturasi' => 85]);

        $this->assertSame(['saturasi oksigen di bawah 90 persen'], $temuan);
    }

    public function test_tanda_mendesak_menghasilkan_tingkat_emergency(): void
    {
        $tingkat = $this->penilai->tingkatTersarankan(['sistolik' => 70, 'saturasi' => 85]);

        $this->assertSame('emergency', $tingkat);
    }

    public function test_tingkat_sesuai_lolos(): void
    {
        // Harus tidak melempar galat.
        $this->penilai->pastikanSesuai(
            ['sistolik' => 70],
            'emergency',
        );

        $this->assertTrue(true);
    }

    public function test_tingkat_tanpa_dukungan_menolak(): void
    {
        $this->expectException(PelanggaranKeselamatanException::class);
        $this->expectExceptionMessage('tidak didukung');

        $this->penilai->pastikanSesuai(
            ['sistolik' => 120],
            'resusitasi',
        );
    }

    public function test_tingkat_doa_tanpa_temuan_diterima(): void
    {
        // DOA (dead on arrival) adalah tingkat yang sah tanpa temuan hidup.
        $this->penilai->pastikanSesuai(
            [],
            'doa',
        );

        $this->assertTrue(true);
    }

    public function test_kriteria_setiap_tingkat_tidak_kosong(): void
    {
        foreach ($this->penilai->kriteria() as $tingkat => $blok) {
            $this->assertNotSame([], $blok, "Tingkat '{$tingkat}' tidak boleh kosong.");
        }
    }
}
