<?php

namespace Tests\Unit;

use App\Enums\JenisFasilitas;
use App\Enums\ModulKlinik;
use App\Support\PeranIzin;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Uji aturan akses tanpa menyentuh database.
 *
 * Perilaku `User::hasIzin()` diuji melalui FeatureTest memakai RefreshDatabase,
 * sedangkan berkas ini menjaga agar matriks PeranIzin tetap konsisten.
 */
class OtorisasiIzinTest extends TestCase
{
    /**
     * Pasangan peran dan izin yang wajib ditolak.
     *
     * Ini adalah padanan "kasus uji negatif" yang diminta catatan analisis
     * (N-03), karena SIMGOS memiliki beberapa aturan hak akses terbalik.
     *
     * @return array<string, array{0: string, 1: string}>
     */
    #[Test]
    #[DataProvider('harusDitolak')]
    public function izin_tidak_boleh_dimiliki_peran(string $peran, string $izin): void
    {
        $this->assertArrayHasKey($peran, PeranIzin::PERAN);

        $didapat = PeranIzin::izinUntukPeran(PeranIzin::PERAN[$peran]);

        $this->assertNotContains(
            $izin,
            $didapat,
            "Peran '{$peran}' seharusnya tidak memiliki izin '{$izin}'.",
        );
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function harusDitolak(): array
    {
        return [
            // Dokter memesan hasil, tetapi tidak boleh menulis atau mengubahnya.
            'dokter tidak menulis hasil lab' => ['Dokter', 'lab.hasil_create'],
            'dokter tidak mengubah hasil lab' => ['Dokter', 'lab.hasil_update'],
            'dokter tidak memfinalkan hasil lab' => ['Dokter', 'lab.hasil_final'],
            // Kasir tidak boleh menyentuh modul klinis.
            'kasir tidak input hasil lab' => ['Kasir', 'lab.hasil_create'],
            'kasir tidak buat tindakan bedah' => ['Kasir', 'bedah.operasi_create'],
            'kasir tidak kelola pengaturan' => ['Kasir', 'settings.role'],
            'kasir tidak buat pasien' => ['Kasir', 'pasien.create'],
            // Apoteker boleh membatalkan resep, tetapi bukan bagian lain.
            'apoteker tidak boleh finalisasi kunjungan' => ['Apoteker', 'pendaftaran.final'],
            'apoteker tidak boleh ubah tarif' => ['Apoteker', 'master_data.tarif'],
            // Perawat tidak mengubah master.
            'perawat tidak boleh ubah master data' => ['Perawat', 'master_data.tarif'],
            'perawat tidak boleh ubah tarif' => ['Perawat', 'master_data.tarif'],
            // Peran Lab boleh input hasil, tetapi tidak boleh menulis rekam medis.
            'lab tidak boleh buat CPPT' => ['Lab', 'pelayanan.soap_dokter'],
        ];
    }

    /**
     * Pasangan peran dan izin yang wajib ada.
     *
     * @return array<string, array{0: string, 1: string}>
     */
    #[Test]
    #[DataProvider('harusDimiliki')]
    public function izin_wajib_dimiliki_peran(string $peran, string $izin): void
    {
        $this->assertArrayHasKey($peran, PeranIzin::PERAN);

        $didapat = PeranIzin::izinUntukPeran(PeranIzin::PERAN[$peran]);

        $this->assertContains(
            $izin,
            $didapat,
            "Peran '{$peran}' wajib memiliki izin '{$izin}'.",
        );
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function harusDimiliki(): array
    {
        return [
            'dokter order lab' => ['Dokter', 'lab.order'],
            'dokter lihat hasil lab' => ['Dokter', 'lab.hasil_view'],
            'dokter buat CPPT' => ['Dokter', 'pelayanan.soap_dokter'],
            'lab input hasil' => ['Lab', 'lab.hasil_create'],
            'lab memfinalkan hasil' => ['Lab', 'lab.hasil_final'],
            'perawat buat asuhan' => ['Perawat', 'asuhan_keperawatan.create'],
            'perawat isi penilaian' => ['Perawat', 'asuhan_keperawatan.update'],
            'bidan buat SOAP bidan' => ['Bidan', 'pelayanan.soap_bidan'],
            'bidan obstetri' => ['Bidan', 'obstetri.persalinan'],
            'bedah buat operasi' => ['Bedah', 'bedah.operasi_create'],
            'bedah catat implan' => ['Bedah', 'bedah.implant'],
            'anastesi persiapan' => ['Anastesi', 'anastesi.persiapan'],
            'kamar pesan tempat tidur' => ['Kamar', 'rawat_inap.permintaan_tempat_tidur'],
            'apoteker batalkan resep' => ['Apoteker', 'apotek.resep_batal'],
            'kasir transaksi' => ['Kasir', 'kasir.transaksi'],
            'keuangan kelola klaim' => ['Keuangan', 'berkas_klaim.submit'],
            'gudang finalisasi opname' => ['Gudang', 'gudang.opname_final'],
            'sdm kelola lisensi' => ['Administrasi_sdm', 'sdm.lisensi'],
            'bridging cek peserta' => ['Bridging', 'bridging_bpjs.peserta_view'],
        ];
    }

    #[Test]
    public function tidak_ada_wildcard_yang_bocor_ke_daftar_izin(): void
    {
        // Wildcard pada deklarasi peran memang disengaja untuk diperluas.
        // Yang diperiksa adalah hasil resolusi: tidak boleh ada '*' atau indeks
        // angka yang tersimpan sebagai nama izin.
        foreach (PeranIzin::PERAN as $namaPeran => $domainPeran) {
            foreach (PeranIzin::izinUntukPeran($domainPeran) as $izin) {
                $this->assertNotSame('*', $izin, "Izin peran '{$namaPeran}' masih wildcard.");
                $this->assertDoesNotMatchRegularExpression('/\.\d+$/', $izin);
            }
        }
    }

    #[Test]
    public function tidak_ada_domain_yang_dideklarasikan_tanpa_aksi(): void
    {
        foreach (PeranIzin::DOMAIN as $domain => $aksi) {
            $this->assertNotEmpty($aksi, "Domain '{$domain}' harus punya minimal satu aksi.");
        }
    }

    #[Test]
    public function daftar_peran_klinik_tidak_melebihi_seluruh_peran(): void
    {
        $klinikPratam = $this->modulAktif(JenisFasilitas::PRATAM->value);
        $peran = PeranIzin::daftarPeran($klinikPratam);

        $this->assertLessThanOrEqual(
            count(PeranIzin::PERAN),
            count($peran),
            'Jumlah peran pada klinik tidak boleh melebihi daftar lengkap.',
        );
    }

    #[Test]
    public function admin_memiliki_izin_paling_banyak(): void
    {
        $jumlahAdmin = count(PeranIzin::izinUntukPeran(PeranIzin::PERAN['Admin']));

        foreach (PeranIzin::PERAN as $namaPeran => $domainPeran) {
            $jumlah = count(PeranIzin::izinUntukPeran($domainPeran));

            $this->assertLessThanOrEqual(
                $jumlahAdmin,
                $jumlah,
                'Peran {$namaPeran} tidak boleh punya izin melebihi Admin.',
            );
        }
    }

    /**
     * @return list<string>
     */
    private function modulAktif(string $jenis): array
    {
        $semua = [];

        foreach (
            array_merge(
                ModulKlinik::defaultAktif(),
                ModulKlinik::tambahanUntuk($jenis),
            ) as $modul
        ) {
            $semua[$modul->value] = $modul->value;
        }

        return array_values($semua);
    }
}
