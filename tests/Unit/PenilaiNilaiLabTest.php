<?php

namespace Tests\Unit;

use App\Enums\JenisKelamin;
use App\Enums\Lab\BenderaNilai;
use App\Models\Lab\LabRentangRujukan;
use App\Services\Lab\PenilaiNilaiLab;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Uji penilaian nilai laboratorium tanpa database.
 *
 * Penilai dibangun dari objek rentang yang dibuat langsung sehingga berkas ini
 * tidak memerlukan database, mengikuti keterbatasan test suite yang memakai
 * database pengembangan.
 */
class PenilaiNilaiLabTest extends TestCase
{
    private function rentang(
        ?float $min = null,
        ?float $max = null,
        ?float $minKritis = null,
        ?float $maxKritis = null,
    ): LabRentangRujukan {
        $rentang = new LabRentangRujukan;

        $rentang->nilai_min = $min;
        $rentang->nilai_max = $max;
        $rentang->nilai_min_kritis = $minKritis;
        $rentang->nilai_max_kritis = $maxKritis;

        return $rentang;
    }

    #[Test]
    public function nilai_dalam_rentang_ditandai_normal(): void
    {
        $penilai = new PenilaiNilaiLab($this->rentang(3.5, 9.5));

        $this->assertSame(BenderaNilai::NORMAL, $penilai->nilai(5.0));
    }

    #[Test]
    public function nilai_di_bawah_rentang_ditandai_rendah(): void
    {
        $penilai = new PenilaiNilaiLab($this->rentang(3.5, 9.5));

        $this->assertSame(BenderaNilai::RENDAH, $penilai->nilai(2.0));
    }

    #[Test]
    public function nilai_di_atas_rentang_ditandai_tinggi(): void
    {
        $penilai = new PenilaiNilaiLab($this->rentang(3.5, 9.5));

        $this->assertSame(BenderaNilai::TINGGI, $penilai->nilai(12.0));
    }

    #[Test]
    public function nilai_pada_batas_rentang_masih_normal(): void
    {
        $penilai = new PenilaiNilaiLab($this->rentang(3.5, 9.5));

        // Rentang rujukan bersifat inklusif di kedua ujung.
        $this->assertSame(BenderaNilai::NORMAL, $penilai->nilai(3.5));
        $this->assertSame(BenderaNilai::NORMAL, $penilai->nilai(9.5));
    }

    #[Test]
    public function ambang_kritis_lebih_didahulukan_daripada_rentang_normal(): void
    {
        // Glukosa: normal 70-140, kritis < 45 atau > 300.
        $penilai = new PenilaiNilaiLab($this->rentang(70.0, 140.0, 45.0, 300.0));

        $this->assertSame(BenderaNilai::KRITIS_RENDAH, $penilai->nilai(30.0));
        $this->assertSame(BenderaNilai::KRITIS_TINGGI, $penilai->nilai(400.0));
    }

    #[Test]
    public function nilai_yang_abnormal_nun_kritis_bukan_kritis(): void
    {
        $penilai = new PenilaiNilaiLab($this->rentang(70.0, 140.0, 45.0, 300.0));

        // 50 berada di bawah normal tetapi belum kritis.
        $this->assertSame(BenderaNilai::RENDAH, $penilai->nilai(50.0));
        $this->assertFalse($penilai->kritis(50.0));
        $this->assertTrue($penilai->abnormal(50.0));
    }

    #[Test]
    public function batas_kritis_sama_dengan_batas_normal(): void
    {
        // Bila batas kritis tidak dipisah dari batas normal, nilai di luar
        // rentang langsung dianggap kritis.
        $penilai = new PenilaiNilaiLab($this->rentang(70.0, 140.0, 70.0, 140.0));

        $this->assertSame(BenderaNilai::KRITIS_RENDAH, $penilai->nilai(60.0));
        $this->assertSame(BenderaNilai::KRITIS_TINGGI, $penilai->nilai(150.0));
        $this->assertSame(BenderaNilai::NORMAL, $penilai->nilai(100.0));
    }

    #[Test]
    public function rentang_satu_sisi_terbuka(): void
    {
        // Hanya batas atas, misalnya pada parameter yang tidak punya batas bawah.
        $atas = new PenilaiNilaiLab($this->rentang(null, 100.0));
        $this->assertSame(BenderaNilai::NORMAL, $atas->nilai(-50.0));
        $this->assertSame(BenderaNilai::TINGGI, $atas->nilai(150.0));

        // Hanya batas bawah.
        $bawah = new PenilaiNilaiLab($this->rentang(10.0, null));
        $this->assertSame(BenderaNilai::RENDAH, $bawah->nilai(5.0));
        $this->assertSame(BenderaNilai::NORMAL, $bawah->nilai(500.0));
    }

    #[Test]
    public function tanpa_rentang_apa_pun_selalu_normal(): void
    {
        $penilai = new PenilaiNilaiLab($this->rentang());

        $this->assertSame(BenderaNilai::NORMAL, $penilai->nilai(-9999.0));
        $this->assertSame(BenderaNilai::NORMAL, $penilai->nilai(9999.0));
    }

    #[Test]
    public function hasil_non_numerik_tidak_dianggap_abnormal(): void
    {
        $penilai = new PenilaiNilaiLab($this->rentang(70.0, 140.0, 45.0, 300.0));

        // "Negatif", "Tidak Terdeteksi", dan sejenisnya tidak punya rentang angka.
        $this->assertSame(BenderaNilai::NORMAL, $penilai->nilaiNonNumerik());
    }

    #[Test]
    #[DataProvider('nilaiKritis')]
    public function nilai_kritis_selalu_berlaku_abnormal(float $hasil, BenderaNilai $harapan): void
    {
        $penilai = new PenilaiNilaiLab($this->rentang(70.0, 140.0, 45.0, 300.0));

        $bendera = $penilai->nilai($hasil);

        $this->assertSame($harapan, $bendera);
        $this->assertTrue($bendera->kritis());
        $this->assertTrue($bendera->abnormal());
    }

    /**
     * @return array<string, array{0: float, 1: BenderaNilai}>
     */
    public static function nilaiKritis(): array
    {
        return [
            'tepat di bawah ambang kritis' => [44.9, BenderaNilai::KRITIS_RENDAH],
            'tepat di atas ambang kritis' => [300.1, BenderaNilai::KRITIS_TINGGI],
            'jauh di bawah' => [1.0, BenderaNilai::KRITIS_RENDAH],
            'jauh di atas' => [1000.0, BenderaNilai::KRITIS_TINGGI],
        ];
    }

    #[Test]
    public function hanya_nilai_kritis_yang_berwarna_merah(): void
    {
        $this->assertSame('text-red-600 font-semibold', BenderaNilai::KRITIS_RENDAH->warna());
        $this->assertSame('text-red-600 font-semibold', BenderaNilai::KRITIS_TINGGI->warna());
        $this->assertSame('text-emerald-600', BenderaNilai::NORMAL->warna());
    }

    #[Test]
    public function hanya_nilai_kritis_yang_abnormal(): void
    {
        $this->assertFalse(BenderaNilai::NORMAL->abnormal());
        $this->assertTrue(BenderaNilai::RENDAH->abnormal());
        $this->assertTrue(BenderaNilai::TINGGI->abnormal());
        $this->assertTrue(BenderaNilai::KRITIS_RENDAH->abnormal());
        $this->assertTrue(BenderaNilai::KRITIS_TINGGI->abnormal());
    }

    #[Test]
    public function jenis_kelamin_menggunakan_kode_bpjs(): void
    {
        $this->assertSame('L', JenisKelamin::LAKI_LAKI->value);
        $this->assertSame('P', JenisKelamin::PEREMPUAN->value);
    }

    #[Test]
    public function rentang_berlaku_untuk_usia(): void
    {
        $rentang = $this->rentang(70.0, 140.0);
        $rentang->usia_min_bulan = 12;
        $rentang->usia_max_bulan = 180;

        $this->assertFalse($rentang->berlakuUntukUsia(6));
        $this->assertTrue($rentang->berlakuUntukUsia(12));
        $this->assertTrue($rentang->berlakuUntukUsia(100));
        $this->assertTrue($rentang->berlakuUntukUsia(180));
        $this->assertFalse($rentang->berlakuUntukUsia(200));
    }

    #[Test]
    public function rentang_terbuka_berlaku_untuk_semua_usia(): void
    {
        $rentang = $this->rentang(70.0, 140.0);
        $rentang->usia_min_bulan = null;
        $rentang->usia_max_bulan = null;

        $this->assertTrue($rentang->berlakuUntukUsia(0));
        $this->assertTrue($rentang->berlakuUntukUsia(600));
    }
}
