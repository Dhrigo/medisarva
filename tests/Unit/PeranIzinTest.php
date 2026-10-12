<?php

namespace Tests\Unit;

use App\Enums\JenisFasilitas;
use App\Enums\ModulKlinik;
use App\Support\PeranIzin;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Uji murni tanpa database.
 *
 * TestCases pada suite ini memakai database pengembangan yang sama, sehingga
 * pengujian pemetaan izin sengaja tidak menyentuh database sama sekali.
 */
class PeranIzinTest extends TestCase
{
    #[Test]
    public function seluruh_izin_terdiri_dari_nama_domain_dan_aksi(): void
    {
        $izin = PeranIzin::semuaIzin();

        $this->assertNotEmpty($izin);
        $this->assertSame(array_values(array_unique($izin)), $izin, 'Izin harus unik.');

        foreach ($izin as $nama) {
            $this->assertMatchesRegularExpression(
                '/^[a-z_]+\.[a-z_]+$/',
                $nama,
                "Izin '{$nama}' harus berbentuk domain.aksi tanpa wildcard.",
            );
        }
    }

    #[Test]
    public function tidak_ada_izin_yang_berisi_indeks_angka(): void
    {
        // Regresi: array_keys() pernah dipakai pada daftar aksi sehingga izin
        // berakhir sebagai 'gudang.0' dan 'gudang.1'.
        foreach (PeranIzin::semuaIzin() as $nama) {
            $this->assertDoesNotMatchRegularExpression(
                '/\.\d+$/',
                $nama,
                "Izin '{$nama}' memuat indeks daftar, bukan nama aksi.",
            );
        }
    }

    #[Test]
    public function semua_izin_pada_peran_terdaftar(): void
    {
        $terdaftar = PeranIzin::semuaIzin();

        foreach (PeranIzin::PERAN as $namaPeran => $domainPeran) {
            $izin = PeranIzin::izinUntukPeran($domainPeran);

            $takDikenal = array_diff($izin, $terdaftar);

            $this->assertSame(
                [],
                array_values($takDikenal),
                "Peran '{$namaPeran}' memakai izin yang tidak terdaftar.",
            );
        }
    }

    #[Test]
    public function admin_mendapat_seluruh_izin(): void
    {
        $this->assertSame(
            PeranIzin::semuaIzin(),
            PeranIzin::izinUntukPeran(PeranIzin::PERAN['Admin']),
        );
    }

    #[Test]
    public function wildcard_domain_menghasilkan_seluruh_aksi_domain(): void
    {
        // Peran Bedah memakai `bedah => ['*']`, sehingga seluruh aksi bedah
        // harus masuk, bukan hanya aksi yang disebut eksplisit.
        $harusAda = array_map(
            fn (string $aksi): string => "bedah.{$aksi}",
            PeranIzin::DOMAIN['bedah'],
        );

        $didapat = PeranIzin::izinUntukPeran(PeranIzin::PERAN['Bedah']);

        foreach ($harusAda as $izin) {
            $this->assertContains($izin, $didapat);
        }

        // Dan tidak boleh ada aksi bedah yang tidak diizinkan.
        $this->assertSame(
            $harusAda,
            array_values(array_filter(
                $didapat,
                fn (string $izin): bool => str_starts_with($izin, 'bedah.'),
            )),
        );
    }

    #[Test]
    public function peran_dokter_tidak_boleh_mengubah_hasil_lab(): void
    {
        // Division of duties: dokter memesan dan membaca hasil, tetapi penulisan
        // hasil laboratorium tetap milik peran Lab.
        $dokter = PeranIzin::izinUntukPeran(PeranIzin::PERAN['Dokter']);

        $this->assertContains('lab.order', $dokter);
        $this->assertContains('lab.hasil_view', $dokter);
        $this->assertNotContains('lab.hasil_create', $dokter);
        $this->assertNotContains('lab.hasil_update', $dokter);
    }

    #[Test]
    public function apoteker_boleh_membatalkan_resep_tetapi_kasir_tidak(): void
    {
        $apoteker = PeranIzin::izinUntukPeran(PeranIzin::PERAN['Apoteker']);
        $kasir = PeranIzin::izinUntukPeran(PeranIzin::PERAN['Kasir']);

        $this->assertContains('apotek.resep_batal', $apoteker);
        $this->assertNotContains('apotek.resep_batal', $kasir);
    }

    #[Test]
    public function peran_khusus_rumah_sakit_tidak_dibuat_pada_instalasi_klinik(): void
    {
        $modulRS = $this->modulAktif(JenisFasilitas::RUMAH_SAKIT->value);

        $peranRS = PeranIzin::daftarPeran($modulRS);

        $this->assertArrayHasKey('Bedah', $peranRS);
        $this->assertArrayHasKey('Anastesi', $peranRS);
        $this->assertArrayHasKey('Kamar', $peranRS);
    }

    #[Test]
    #[DataProvider('jenisKlinik')]
    public function peran_rumah_sakit_tidak_ada_pada_klinik(string $jenis): void
    {
        $peran = PeranIzin::daftarPeran($this->modulAktif($jenis));

        $this->assertArrayNotHasKey('Bedah', $peran);
        $this->assertArrayNotHasKey('Anastesi', $peran);
        $this->assertArrayNotHasKey('Kamar', $peran);
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function jenisKlinik(): array
    {
        return [
            'klinik pratam' => [JenisFasilitas::PRATAM->value],
            'klinik utama' => [JenisFasilitas::UTAMA->value],
        ];
    }

    #[Test]
    public function daftar_peran_selalu_memuat_admin(): void
    {
        foreach (array_keys(JenisFasilitas::cases()) as $jenis) {
            $peran = PeranIzin::daftarPeran($this->modulAktif($jenis));

            $this->assertArrayHasKey('Admin', $peran, "Admin wajib ada pada {$jenis}.");
        }
    }

    #[Test]
    public function modul_rumah_sakit_tidak_aktif_pada_klinik(): void
    {
        foreach ([
            ModulKlinik::RAWAT_INAP,
            ModulKlinik::BEDAH,
            ModulKlinik::OBSTETRI,
            ModulKlinik::INA_CBG,
        ] as $modul) {
            $klinikPratam = $this->modulAktif(JenisFasilitas::PRATAM->value);
            $klinikUtama = $this->modulAktif(JenisFasilitas::UTAMA->value);

            $this->assertNotContains($modul->value, $klinikPratam);
            $this->assertNotContains($modul->value, $klinikUtama);
        }
    }

    #[Test]
    public function modul_inti_aktif_pada_seluruh_jenis_fasilitas(): void
    {
        foreach (JenisFasilitas::cases() as $jenis) {
            $aktif = $this->modulAktif($jenis->value);

            foreach (ModulKlinik::defaultAktif() as $modul) {
                $this->assertContains(
                    $modul->value,
                    $aktif,
                    "Modul '{$modul->value}' harus aktif pada {$jenis->value}.",
                );
            }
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
