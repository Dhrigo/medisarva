<?php

namespace Tests\Unit;

use App\Enums\JenisKelamin;
use App\Enums\Lab\BenderaNilai;
use App\Enums\StatusHasilLab;
use App\Enums\StatusOrderLab;
use App\Models\Module\Pasien\Pasien;
use App\Services\Lab\PenyimpanHasilLab;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Uji perhitungan usia dan konversi nilai tanpa database.
 */
class PenyimpanHasilLabTest extends TestCase
{
    private function layanan(): PenyimpanHasilLab
    {
        return new PenyimpanHasilLab;
    }

    private function pasien(string $lahir, ?string $jk = 'L'): Pasien
    {
        $pasien = new Pasien;
        $pasien->tanggal_lahir = $lahir;
        $pasien->jenis_kelamin = $jk;

        return $pasien;
    }

    #[Test]
    public function usia_dihitung_dalam_bulan(): void
    {
        $pasien = $this->pasien('2024-01-15');
        $acuan = new \DateTimeImmutable('2025-01-15');

        // Tepat satu tahun = 12 bulan.
        $this->assertSame(12, $this->layanan()->usiaBulan($pasien, $acuan));
    }

    #[Test]
    public function usia_bayi_dihitung_benar(): void
    {
        $pasien = $this->pasien('2025-01-15');
        $acuan = new \DateTimeImmutable('2025-03-20');

        // 1 Januari -> 20 Maret = 2 bulan 5 hari.
        $this->assertSame(2, $this->layanan()->usiaBulan($pasien, $acuan));
    }

    #[Test]
    public function usia_lahir_sama_dengan_nol_bulan(): void
    {
        $pasien = $this->pasien('2025-08-11');

        $this->assertSame(0, $this->layanan()->usiaBulan($pasien, new \DateTimeImmutable('2025-08-11')));
    }

    #[Test]
    public function tanggal_lahir_kosong_ditolak(): void
    {
        $pasien = $this->pasien('');

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches('/tanggal lahir/i');

        $this->layanan()->usiaBulan($pasien, new \DateTimeImmutable('2025-01-01'));
    }

    #[Test]
    public function tanggal_lahir_tidak_valid_ditolak(): void
    {
        $pasien = $this->pasien('bukan-tanggal');

        $this->expectException(\RuntimeException::class);

        $this->layanan()->usiaBulan($pasien, new \DateTimeImmutable('2025-01-01'));
    }

    #[Test]
    public function usia_tidak_pernah_negatif(): void
    {
        // Lahir setelah tanggal acuan tidak boleh menghasilkan usia negatif.
        $pasien = $this->pasien('2026-01-01');

        $this->assertSame(0, $this->layanan()->usiaBulan($pasien, new \DateTimeImmutable('2025-01-01')));
    }

    #[Test]
    #[DataProvider('nilaiTeks')]
    public function teks_hasil_dikonversi_ke_angka(string $teks, ?float $harapan): void
    {
        $this->assertSame($harapan, $this->layanan()->keAngka($teks));
    }

    /**
     * @return array<string, array{0: string, 1: float|null}>
     */
    public static function nilaiTeks(): array
    {
        return [
            'angka bulat' => ['100', 100.0],
            'angka desimal koma' => ['5,5', 5.5],
            'angka desimal titik' => ['5.5', 5.5],
            'dengan spasi' => [' 7,2 ', 7.2],
            'nilai negatif' => ['-3', -3.0],
            'teks nonnumerik' => ['Negatif', null],
            'kosong' => ['', null],
            'lebih kecil dari' => ['<0,01', null],
            'campur' => ['Positif (+)', null],
        ];
    }

    #[Test]
    public function status_order_final_tidak_bisa_diubah_kembali(): void
    {
        $this->assertFalse(StatusOrderLab::SELESAI->bolehKe(StatusOrderLab::DRAF));
        $this->assertFalse(StatusOrderLab::SELESAI->bolehKe(StatusOrderLab::DIBATALKAN));
        $this->assertFalse(StatusOrderLab::DIBATALKAN->bolehKe(StatusOrderLab::SEDANG_DIPROSES));
    }

    #[Test]
    public function status_order_bisa_dibatalkan_sebelum_final(): void
    {
        $this->assertTrue(StatusOrderLab::DRAF->bolehKe(StatusOrderLab::DIBATALKAN));
        $this->assertTrue(StatusOrderLab::DIKIRIM->bolehKe(StatusOrderLab::DIBATALKAN));
        $this->assertTrue(StatusOrderLab::SEDANG_DIPROSES->bolehKe(StatusOrderLab::DIBATALKAN));
    }

    #[Test]
    public function status_order_mundur_ke_bawah_hanya_satu_langkah(): void
    {
        $this->assertTrue(StatusOrderLab::SEDANG_DIPROSES->bolehKe(StatusOrderLab::DIKIRIM));
        $this->assertFalse(StatusOrderLab::SEDANG_DIPROSES->bolehKe(StatusOrderLab::DRAF));
    }

    #[Test]
    public function status_order_lompat_maju_diizinkan(): void
    {
        $this->assertTrue(StatusOrderLab::DRAF->bolehKe(StatusOrderLab::SELESAI));
        $this->assertTrue(StatusOrderLab::DRAF->bolehKe(StatusOrderLab::SEDANG_DIPROSES));
    }

    #[Test]
    public function transisi_ke_status_yang_sama_selalu_diizinkan(): void
    {
        foreach (StatusOrderLab::cases() as $status) {
            $this->assertTrue($status->bolehKe($status));
        }
    }

    #[Test]
    public function hanya_hasil_final_yang_boleh_dibaca(): void
    {
        $this->assertTrue(StatusHasilLab::SUDAH_FINAL->bolehDibaca());
        $this->assertFalse(StatusHasilLab::BELUM_ADA->bolehDibaca());
        $this->assertFalse(StatusHasilLab::BELUM_FINAL->bolehDibaca());
        $this->assertFalse(StatusHasilLab::TIDAK_VALID->bolehDibaca());
    }

    #[Test]
    public function hasil_kritis_menandai_status_yang_berbeda(): void
    {
        $this->assertTrue(BenderaNilai::KRITIS_RENDAH->kritis());
        $this->assertTrue(BenderaNilai::KRITIS_TINGGI->kritis());
        $this->assertFalse(BenderaNilai::NORMAL->kritis());
        $this->assertFalse(BenderaNilai::RENDAH->kritis());
        $this->assertFalse(BenderaNilai::TINGGI->kritis());
    }

    #[Test]
    public function gender_dibaca_dari_pasien(): void
    {
        $perempuan = $this->pasien('1990-01-01', 'P');

        $this->assertSame(JenisKelamin::PEREMPUAN, JenisKelamin::tryFrom((string) $perempuan->jenis_kelamin));

        // Tanpa gender, rujukan untuk semua jenis kelamin tetap berlaku.
        $tanpaJk = $this->pasien('1990-01-01', null);
        $this->assertNull(JenisKelamin::tryFrom((string) $tanpaJk->jenis_kelamin));
    }
}
