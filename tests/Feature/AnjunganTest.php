<?php

namespace Tests\Feature;

use App\Models\Module\Anjungan\Aksi;
use App\Models\Module\Pasien\Pasien;
use App\Services\Anjungan\LayananAksi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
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

    public function test_checkin_memakai_nama_dari_data_pasien(): void
    {
        Pasien::create([
            'uuid' => (string) Str::uuid(),
            'no_rm' => '000123',
            'nama' => 'Pasien Anjungan',
            'kewarganegaraan' => 'WNI',
        ]);

        $aksi = (new LayananAksi)->checkin('000123', ['jenis' => 'poli']);

        $this->assertSame('000123', $aksi->no_rm);
        $this->assertSame('Pasien Anjungan', $aksi->nama_pasien);
        $this->assertSame('menunggu', $aksi->status);
    }

    public function test_checkin_rm_tak_terdaftar_ditolak(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Nomor RM tidak terdaftar.');

        (new LayananAksi)->checkin('999999', ['jenis' => 'loket']);
    }

    public function test_panggil_berikutnya_memilih_yang_tertua(): void
    {
        $layanan = new LayananAksi;

        $pertama = $layanan->daftar(['jenis' => 'loket']);
        $layanan->daftar(['jenis' => 'loket']);

        $terpanggil = $layanan->panggilBerikutnya('loket');

        $this->assertSame($pertama->id, $terpanggil->id);
        $this->assertSame('dipanggil', $terpanggil->status);
        $this->assertSame(0, $layanan->posisi($terpanggil));
    }

    public function test_panggil_berikutnya_kosong_ditolak(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Tidak ada antrean menunggu.');

        (new LayananAksi)->panggilBerikutnya('lab');
    }

    public function test_posisi_menghitung_urutan_menunggu(): void
    {
        $layanan = new LayananAksi;

        $layanan->daftar(['jenis' => 'poli']);
        $kedua = $layanan->daftar(['jenis' => 'poli']);
        $layanan->daftar(['jenis' => 'lab']);

        $this->assertSame(2, $layanan->posisi($kedua));
    }

    public function test_selesaikan_ditolak_bila_sudah_batal(): void
    {
        $layanan = new LayananAksi;

        $aksi = $layanan->daftar(['jenis' => 'loket']);
        $layanan->batalkan($aksi);

        $this->expectException(RuntimeException::class);

        $layanan->selesaikan($aksi->refresh());
    }
}
