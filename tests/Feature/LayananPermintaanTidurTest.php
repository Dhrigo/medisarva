<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Exceptions\RawatInapException;
use App\Services\RawatInap\LayananPermintaanTidur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Uji penugasan tempat tidur.
 *
 * Aturan yang diuji: penugasan atomik, tempat tidur tidak dipakai ganda, dan
 * pelepasan tidak meninggalkan tempat tersangkut.
 */
final class LayananPermintaanTidurTest extends TestCase
{
    use RefreshDatabase;

    private LayananPermintaanTidur $layanan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->layanan = new LayananPermintaanTidur;
    }

    private int $ruanganId = 0;

    private int $kamarId = 0;

    private function siapkanRumah(): array
    {
        // Ruangan, kamar, dan satu tempat tidur.
        $ruanganId = DB::table('rawat_inap_ruangans')->insertGetId([
            'kode' => 'VD',
            'nama' => 'Ruang Visi',
            'jenis_ruang' => 'reguler',
            'aktif' => true,
        ]);

        $kamarId = DB::table('rawat_inap_kamars')->insertGetId([
            'rawat_inap_ruangan_id' => $ruanganId,
            'nama_kamar' => '201',
            'kelas' => 2,
        ]);

        $tidur1 = DB::table('rawat_inap_tempat_tidurs')->insertGetId([
            'rawat_inap_kamar_id' => $kamarId,
            'nama_tempat_tidur' => 'A',
            'status' => 'kosong',
        ]);

        $tidur2 = DB::table('rawat_inap_tempat_tidurs')->insertGetId([
            'rawat_inap_kamar_id' => $kamarId,
            'nama_tempat_tidur' => 'B',
            'status' => 'kosong',
        ]);

        $permintaan = DB::table('rawat_inap_permintaan_tempat_tidurs')->insertGetId([
            'prioritas' => 1,
            'status' => 'kosong',
        ]);

        return compact('ruanganId', 'kamarId', 'tidur1', 'tidur2', 'permintaan');
    }

    public function test_kohirkan_atomik(): void
    {
        $data = $this->siapkanRumah();

        $this->layanan->kohirkan($data['permintaan'], $data['tidur1'], null);

        $this->assertSame('terisi', DB::table('rawat_inap_tempat_tidurs')->where('id', $data['tidur1'])->value('status'));
        $this->assertSame('dipenuhi', DB::table('rawat_inap_permintaan_tempat_tidurs')->where('id', $data['permintaan'])->value('status'));
        $this->assertSame((string) $data['tidur1'], (string) DB::table('rawat_inap_permintaan_tempat_tidurs')->where('id', $data['permintaan'])->value('tempat_tidur_id'));
    }

    public function test_tempat_tidur_tidak_kosong_ditolak(): void
    {
        $data = $this->siapkanRumah();

        // Tidur pertama dipenuhi; kohirkan kedua ke tidur sama harus gagal.
        $this->layanan->kohirkan($data['permintaan'], $data['tidur1'], null);

        // Permintaan kedua untuk tidur yang sama harus ditolak.
        $permintaan2 = DB::table('rawat_inap_permintaan_tempat_tidurs')->insertGetId([
            'prioritas' => 1,
            'status' => 'kosong',
        ]);

        $this->expectException(RawatInapException::class);
        $this->expectExceptionMessage('tidak kosong');

        $this->layanan->kohirkan($permintaan2, $data['tidur1'], null);
    }

    public function test_permintaan_sudah_dipenuhi_tidak_diproses_ulang(): void
    {
        $data = $this->siapkanRumah();

        $this->layanan->kohirkan($data['permintaan'], $data['tidur1'], null);

        $this->expectException(RawatInapException::class);
        $this->expectExceptionMessage('dipenuhi');

        $this->layanan->kohirkan($data['permintaan'], $data['tidur2'], null);
    }

    public function test_alasan_wajib_saat_pelepasan(): void
    {
        $this->expectException(RawatInapException::class);
        $this->expectExceptionMessage('wajib diisi');

        $this->layanan->lepas(999, null, '   ');
    }

    public function test_lepas_permintaan_tak_ada_ditolak(): void
    {
        $this->expectException(RawatInapException::class);
        $this->expectExceptionMessage('tidak berstatus dipenuhi');

        $this->layanan->lepas(999, null, 'Salah id harus bersurat, bukan diam.');
    }

    public function test_kosong_menghasilkan_daftar_tersortir(): void
    {
        $data = $this->siapkanRumah();

        $daftar = $this->layanan->kosong();

        $this->assertCount(2, $daftar);
        $this->assertSame('201', $daftar[0]->nama_kamar);
        $this->assertSame('reguler', $daftar[0]->jenis_ruang);
    }

    public function test_jumlah_kosong_per_jenis(): void
    {
        $data = $this->siapkanRumah();

        $jumlah = $this->layanan->jumlahPerJenisRuang();

        $this->assertSame(2, $jumlah['reguler']);
    }

    public function test_hitung_kosong(): void
    {
        $data = $this->siapkanRumah();

        $this->assertSame(2, $this->layanan->hitungKosong());
    }

    public function test_pelepas_mengembalikan_tempat_ke_kosong(): void
    {
        $data = $this->siapkanRumah();

        $this->layanan->kohirkan($data['permintaan'], $data['tidur1'], null);

        $this->layanan->lepas($data['permintaan'], null, 'Pasien pulang');

        $this->assertSame('kosong', DB::table('rawat_inap_tempat_tidurs')->where('id', $data['tidur1'])->value('status'));
        // Permintaan tetap berstatus kosong dan bisa kembali diproces.
        $this->assertSame('kosong', DB::table('rawat_inap_permintaan_tempat_tidurs')->where('id', $data['permintaan'])->value('status'));
        $this->assertNull(DB::table('rawat_inap_permintaan_tempat_tidurs')->where('id', $data['permintaan'])->value('tempat_tidur_id'));
    }
}
