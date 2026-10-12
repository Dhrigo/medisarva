<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\Bedah\StatusOperasi;
use App\Exceptions\OperasiException;
use App\Models\Bedah\Operasi;
use App\Models\Module\Pasien\Pasien;
use App\Models\Module\Pemdaftaran\Pendaftaran;
use App\Services\Bedah\LayananOperasi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Uji operasi bedah beserta durasi dan implan.
 */
final class LayananOperasiTest extends TestCase
{
    use RefreshDatabase;

    private LayananOperasi $layanan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->layanan = new LayananOperasi;
    }

    private function operasi(array $ubah = []): Operasi
    {
        $pasien = Pasien::create([
            'uuid' => (string) Str::uuid(),
            'no_rm' => 'RM-'.Str::upper(Str::random(8)),
            'nama' => 'Uji Operasi',
            'kewarganegaraan' => 'WNI',
        ]);

        $pendaftaran = Pendaftaran::create([
            'pasien_id' => $pasien->id,
            'nomor_rm' => $pasien->no_rm,
            'nomor_register' => 'REG-'.Str::upper(Str::random(6)),
            'tanggal_kujungan' => now()->toDateTimeString(),
            'poli_id' => 1,
            'dokter_id' => 1,
            'Penjamin' => '-',
        ]);

        return Operasi::create(array_merge([
            'pendaftaran_id' => $pendaftaran->id,
            'pasien_id' => $pasien->id,
            'nama_operasi' => 'Apendektomi',
            'tanggal_mulai' => '2026-10-12 08:00:00',
            'status' => StatusOperasi::Dijadwalkan,
            'laporan_operasi' => null,
        ], $ubah));
    }

    public function test_mulai_dari_dijadwalkan(): void
    {
        $operasi = $this->operasi();
        $this->layanan->mulai($operasi);

        $this->assertSame(StatusOperasi::DalamProses, $operasi->fresh()->status);
    }

    public function test_selesaikan_menghitung_durasi(): void
    {
        $operasi = $this->operasi([
            'tanggal_mulai' => '2026-10-12 08:00:00',
            'laporan_operasi' => 'Prosedur berhasil',
        ]);
        $this->layanan->mulai($operasi);
        $this->layanan->selesaikan($operasi->fresh(), '2026-10-12 09:45:00');

        $hasil = $operasi->fresh();

        $this->assertSame(StatusOperasi::Selesai, $hasil->status);
        $this->assertSame(105, $hasil->durasi_menit, 'Durasi 1 jam 45 menit = 105 menit.');
        $this->assertNotNull($hasil->tanggal_selesai);
    }

    public function test_waktu_selesai_lebih_awal_ditolak(): void
    {
        $operasi = $this->operasi([
            'tanggal_mulai' => '2026-10-12 08:00:00',
            'laporan_operasi' => 'Prosedur berhasil',
        ]);
        $this->layanan->mulai($operasi);

        $this->expectException(OperasiException::class);
        $this->expectExceptionMessage('lebih awal');

        $this->layanan->selesaikan($operasi->fresh(), '2026-10-12 07:00:00');
    }

    public function test_implan_tanpa_nomor_seri_ditolak(): void
    {
        $operasi = $this->operasi([
            'menggunakan_implan' => true,
            'jenis_implan' => 'Plat Plate',
            'nama_implan' => 'Titanium Plate 6',
            'no_seri_implan' => null,
        ]);
        $this->layanan->mulai($operasi);

        $this->expectException(OperasiException::class);
        $this->expectExceptionMessage('implan');

        $this->layanan->selesaikan($operasi->fresh(), '2026-10-12 09:00:00');
    }

    public function test_implan_lengkap_lolos(): void
    {
        $operasi = $this->operasi([
            'menggunakan_implan' => true,
            'jenis_implan' => 'Plat Plate',
            'nama_implan' => 'Titanium Plate 6',
            'no_seri_implan' => 'SN-123456',
            'laporan_operasi' => 'Prosedur berhasil, tidak ada komplikasi',
        ]);
        $this->layanan->mulai($operasi);
        $hasil = $this->layanan->selesaikan($operasi->fresh(), '2026-10-12 09:00:00');

        $this->assertSame(60, $hasil->durasi_menit);
    }

    public function test_tanpa_laporan_operasi_ditolak(): void
    {
        $operasi = $this->operasi(['laporan_operasi' => null]);
        $this->layanan->mulai($operasi);

        $this->expectException(OperasiException::class);
        $this->expectExceptionMessage('Laporan operasi');

        $this->layanan->selesaikan($operasi->fresh(), '2026-10-12 09:00:00');
    }

    public function test_selesai_tidak_lagi_diproses(): void
    {
        $operasi = $this->operasi(['laporan_operasi' => 'Prosedur berhasil']);
        $this->layanan->mulai($operasi);
        $this->layanan->selesaikan($operasi->fresh(), '2026-10-12 09:00:00');

        $this->expectException(OperasiException::class);
        $this->expectExceptionMessage('tidak dapat diproses');

        $this->layanan->mulai($operasi->fresh());
    }

    public function test_batalkan_dari_dijadwalkan(): void
    {
        $operasi = $this->operasi();
        $hasil = $this->layanan->batalkan($operasi, 'Pasien batal datang');

        $this->assertSame(StatusOperasi::Batal, $hasil->status);
        $this->assertSame('Pasien batal datang', $hasil->alasan_pembatalan);
    }

    public function test_batalkan_setelah_selesai_ditolak(): void
    {
        $operasi = $this->operasi(['laporan_operasi' => 'Prosedur berhasil']);
        $this->layanan->mulai($operasi);
        $this->layanan->selesaikan($operasi->fresh(), '2026-10-12 09:00:00');

        $this->expectException(OperasiException::class);
        $this->expectExceptionMessage('tidak dapat diproses');

        $this->layanan->batalkan($operasi->fresh(), 'Batal');
    }
}
