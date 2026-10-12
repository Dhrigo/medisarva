<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\JenisSkalaPenilaian;
use App\Enums\JenisSurat;
use App\Enums\TitikRekonsiliasi;
use App\Exceptions\PelayananException;
use App\Exceptions\SdmException;
use App\Exceptions\SuratException;
use App\Models\Module\Pasien\Pasien;
use App\Models\Module\Pemdaftaran\Pendaftaran;
use App\Models\Module\SDM\Dokter;
use App\Models\Pelayanan\RekonsiliasiObat;
use App\Models\Sdm\Lisensi;
use App\Services\Pelayanan\LayananPenilaian;
use App\Services\Pelayanan\LayananRekonsiliasiObat;
use App\Services\Pelayanan\LayananSurat;
use App\Services\Sdm\LayananLisensi;
use App\Services\Shared\NomorDokumen;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Uji domain pelayanan kecil (N-99): surat medis, rekonsiliasi obat tiga
 * titik, dan skala penilaian dengan skor dihitung server (Morse), lalu
 * lisensi STR dokter (N-60).
 */
final class PelayananN99Test extends TestCase
{
    use RefreshDatabase;

    private LayananSurat $surat;

    private LayananRekonsiliasiObat $rekonsiliasi;

    private LayananPenilaian $penilaian;

    private LayananLisensi $lisensi;

    private Pasien $pasien;

    private Pendaftaran $pendaftaran;

    protected function setUp(): void
    {
        parent::setUp();

        $generator = new NomorDokumen;
        $this->surat = new LayananSurat($generator);
        $this->rekonsiliasi = new LayananRekonsiliasiObat;
        $this->penilaian = new LayananPenilaian;
        $this->lisensi = new LayananLisensi;

        $this->pasien = Pasien::create([
            'uuid' => (string) Str::uuid(),
            'no_rm' => 'RM-'.Str::upper(Str::random(8)),
            'nama' => 'Uji N99',
            'kewarganegaraan' => 'WNI',
        ]);

        $this->pendaftaran = Pendaftaran::create([
            'pasien_id' => $this->pasien->id,
            'nomor_rm' => $this->pasien->no_rm,
            'nomor_register' => 'REG-'.Str::upper(Str::random(6)),
            'tanggal_kujungan' => now()->toDateTimeString(),
            'poli_id' => 1,
            'dokter_id' => 1,
            'Penjamin' => '-',
            'final_hasil' => true,
        ]);
    }

    public function test_surat_sakit_tersimpan_dengan_nomor_dan_detail(): void
    {
        $surat = $this->surat->terbitkan($this->pendaftaran, JenisSurat::SAKIT, [
            'mulai' => today()->toDateString(),
            'jumlah_hari' => 3,
            'diagnosis' => 'Demam tifoid A01.0',
        ], 5);

        $this->assertSame(JenisSurat::SAKIT, $surat->jenis);
        $this->assertStringStartsWith(now()->format('ymd').'-', $surat->nomor);
        $this->assertSame(3, $surat->detail['jumlah_hari']);
    }

    public function test_satu_surat_per_jenis_per_kunjungan(): void
    {
        $this->surat->terbitkan($this->pendaftaran, JenisSurat::SAKIT, [
            'mulai' => today()->toDateString(),
            'jumlah_hari' => 2,
            'diagnosis' => 'Faringitis',
        ], 5);

        $this->expectException(SuratException::class);
        $this->expectExceptionMessage('sudah ada');

        $this->surat->terbitkan($this->pendaftaran->fresh(), JenisSurat::SAKIT, [
            'mulai' => today()->toDateString(),
            'jumlah_hari' => 1,
            'diagnosis' => 'Faringitis',
        ], 5);
    }

    public function test_surat_sakit_hari_nol_ditolak(): void
    {
        $this->expectException(SuratException::class);
        $this->expectExceptionMessage('lebih besar dari nol');

        $this->surat->terbitkan($this->pendaftaran, JenisSurat::SAKIT, [
            'mulai' => today()->toDateString(),
            'jumlah_hari' => 0,
            'diagnosis' => 'Diare',
        ]);
    }

    public function test_surat_sakit_wajib_semua_kolom_detail(): void
    {
        $this->expectException(SuratException::class);
        $this->expectExceptionMessage('wajib diisi');

        $this->surat->terbitkan($this->pendaftaran, JenisSurat::SAKIT, [
            'mulai' => today()->toDateString(),
            'jumlah_hari' => 2,
        ]);
    }

    public function test_rekonsiliasi_disimpan_per_titik_dan_diperbarui(): void
    {
        $daftar = [[
            'name' => 'Paracetamol',
            'dosis' => '500 mg',
            'rute' => 'oral',
            'frekuensi' => '3x sehari',
            'berlanjut' => true,
        ]];

        $this->rekonsiliasi->catat($this->pendaftaran, TitikRekonsiliasi::ADMISI, $daftar, 'Admisi ICU', 1);
        $discharge = $this->rekonsiliasi->catat($this->pendaftaran->fresh(), TitikRekonsiliasi::DISCHARGE, $daftar, null, 2);

        $this->assertSame(TitikRekonsiliasi::DISCHARGE, $discharge->titik);
        $this->assertSame(2, RekonsiliasiObat::query()->where('pendaftaran_id', $this->pendaftaran->id)->count());
    }

    public function test_rekonsiliasi_daftar_kosong_ditolak(): void
    {
        $this->expectException(PelayananException::class);
        $this->expectExceptionMessage('tidak boleh kosong');

        $this->rekonsiliasi->catat($this->pendaftaran, TitikRekonsiliasi::ADMISI, []);
    }

    public function test_rekonsiliasi_belum_lengkap_ditetapkan_riwayat_tiga_titik(): void
    {
        $daftar = [['name' => 'O', 'dosis' => 'D', 'rute' => 'IV']];
        $this->rekonsiliasi->catat($this->pendaftaran, TitikRekonsiliasi::ADMISI, $daftar);
        $this->rekonsiliasi->catat($this->pendaftaran->fresh(), TitikRekonsiliasi::DISCHARGE, $daftar);

        $this->expectException(PelayananException::class);
        $this->expectExceptionMessage('belum lengkap');

        $this->rekonsiliasi->periksaKelengkapan($this->pendaftaran->fresh());
    }

    public function test_morse_dihitung_server_mengikuti_bobot_simgos(): void
    {
        $nilai = $this->penilaian->catat($this->pendaftaran, JenisSkalaPenilaian::MORSE, [
            'riwayat_jatuh' => 1,
            'diagnosis' => 1,
            'alat_bantu' => 0,
            'heparin' => 1,
            'gaya_berjalan' => 2,
            'kesadaran' => 0,
        ], null, 5);

        $skor = $this->penilaian->catat($this->pendaftaran->fresh(), JenisSkalaPenilaian::MORSE, [
            'riwayat_jatuh' => 1,
            'diagnosis' => 1,
            'alat_bantu' => 0,
            'heparin' => 1,
            'gaya_berjalan' => 2,
            'kesadaran' => 0,
        ]);

        // 25 + 15 + 0 + 20 + 20 + 0 = 80.
        $this->assertSame(80, $skor->skor);
        $this->assertSame(80, $nilai->skor);
    }

    public function test_morse_komponen_tak_dikenal_ditolak(): void
    {
        $this->expectException(PelayananException::class);

        $this->penilaian->catat($this->pendaftaran, JenisSkalaPenilaian::MORSE, [
            'riwayat_jatuh' => 9,
        ]);
    }

    public function test_dokter_tanpa_str_aktif_ditolak(): void
    {
        $dokter = Dokter::create(['nama' => 'Dr Tanpa STR', 'nik' => '317'.rand(1000, 9999), 'poli' => 'ANAK', 'npwp' => '01.3170000', 'tgl_masuk' => today(), 'kewarganegaraan' => 'WNI', 'kode' => 'D9', 'status_pegawaian' => 1]);

        $this->expectException(SdmException::class);

        $this->lisensi->tegakkan($dokter);
    }

    public function test_str_aktif_boleh_melayani(): void
    {
        $dokter = Dokter::create(['nama' => 'Dr Bergel', 'nik' => '327'.rand(1000, 9999), 'poli' => 'ANAK', 'npwp' => '01.3270000', 'tgl_masuk' => today(), 'kewarganegaraan' => 'WNI', 'kode' => 'D2', 'status_pegawaian' => 1]);

        Lisensi::create([
            'dokter_id' => $dokter->id,
            'jenis' => 'str',
            'nomor' => 'STR-123',
            'mulai' => today()->subYear(),
            'berakhir' => today()->addYear(),
        ]);

        $this->assertTrue($this->lisensi->bolehMelayani($dokter));
        $this->lisensi->tegakkan($dokter);
    }

    public function test_str_kedaluwarsa_ditolak(): void
    {
        $dokter = Dokter::create(['nama' => 'Dr Kedaluwarsa', 'nik' => '337'.rand(1000, 9999), 'poli' => 'ANAK', 'npwp' => '01.3370000', 'tgl_masuk' => today(), 'kewarganegaraan' => 'WNI', 'kode' => 'D3', 'status_pegawaian' => 1]);

        Lisensi::create([
            'dokter_id' => $dokter->id,
            'jenis' => 'str',
            'nomor' => 'STR-999',
            'mulai' => today()->subYears(6),
            'berakhir' => today()->subDay(),
        ]);

        $this->assertFalse($this->lisensi->bolehMelayani($dokter));

        // SIP yang akan berakhir 15 hari lagi masuk peringatan.
        Lisensi::create([
            'dokter_id' => $dokter->id,
            'jenis' => 'sip',
            'nomor' => 'SIP-777',
            'mulai' => today()->subYear(),
            'berakhir' => today()->addDays(15),
        ]);

        $peringatan = $this->lisensi->berakhirDalam(today(), today()->addMonth());

        $this->assertSame(1, $peringatan->count());
        $this->assertSame('sip', $peringatan->first()->jenis);
    }
}
