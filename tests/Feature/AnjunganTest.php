<?php

namespace Tests\Feature;

use App\Models\Module\Anjungan\Aksi;
use App\Services\Anjungan\LayananAksi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class AnjunganTest extends TestCase
{
    use RefreshDatabase;

    public function test_daftar_kode_unik_per_jenis_dua_kali_hasil_berbeda(): void
    {
        $layanan = new LayananAksi;

        $pertama = $layanan->daftar(['jenis' => 'poli']);
        $kedua = $layanan->daftar(['jenis' => 'poli']);

        $this->assertNotSame($pertama->kode_panggil, $kedua->kode_panggil);
        $this->assertSame('menunggu', $pertama->status);
        $this->assertSame('menunggu', $kedua->status);
        $this->assertSame(today()->toDateString(), $pertama->tanggal->toDateString());
        $this->assertSame(2, Aksi::query()->count());
    }

    public function test_daftar_lalu_panggil_status_dipanggil_dengan_waktu(): void
    {
        $layanan = new LayananAksi;

        $aksi = $layanan->daftar([
            'jenis' => 'loket',
            'no_rm' => '00-12-34',
            'nama_pasien' => 'Siti Aminah',
        ]);

        $this->assertNull($aksi->waktu_dipanggil);

        $terpanggil = $layanan->panggil($aksi);

        $this->assertSame('dipanggil', $terpanggil->status);
        $this->assertNotNull($terpanggil->waktu_dipanggil);
        $this->assertSame($aksi->kode_panggil, $terpanggil->antrian);
    }

    public function test_batalkan_ditolak_setelah_selesai(): void
    {
        $layanan = new LayananAksi;

        $aksi = $layanan->daftar(['jenis' => 'apotek']);
        $layanan->panggil($aksi);
        $layanan->selesaikan($aksi);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Sudah dilayani');

        $layanan->batalkan($aksi);
    }

    public function test_jenis_dipilih_prefix_benar(): void
    {
        $layanan = new LayananAksi;

        $lab = $layanan->daftar(['jenis' => 'lab']);
        $loket = $layanan->daftar(['jenis' => 'loket']);
        $bot = $layanan->daftar(['jenis' => 'apotek']);
        $poli = $layanan->daftar(['jenis' => 'poli']);

        $this->assertSame('LAB-01', $lab->kode_panggil);
        $this->assertSame('LOK-01', $loket->kode_panggil);
        $this->assertSame('BOT-01', $bot->kode_panggil);
        $this->assertSame('POLI-01', $poli->kode_panggil);
    }
}
