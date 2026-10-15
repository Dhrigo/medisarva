<?php

namespace Tests\Unit;

use App\Enums\JenisFasilitas;
use App\Enums\ModulKlinik;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class JenisFasilitasTest extends TestCase
{
    #[Test]
    public function hanya_rumah_sakit_yang_mendukung_rawat_inap(): void
    {
        $this->assertTrue(JenisFasilitas::RUMAH_SAKIT->supportsInap());
        $this->assertFalse(JenisFasilitas::PRATAM->supportsInap());
        $this->assertFalse(JenisFasilitas::UTAMA->supportsInap());
    }

    #[Test]
    public function setiap_jenis_memiliki_label(): void
    {
        foreach (JenisFasilitas::cases() as $jenis) {
            $this->assertNotSame('', $jenis->label());
        }
    }

    #[Test]
    public function options_memuat_seluruh_jenis(): void
    {
        $options = JenisFasilitas::options();

        $this->assertCount(count(JenisFasilitas::cases()), $options);

        foreach (JenisFasilitas::cases() as $jenis) {
            $this->assertArrayHasKey($jenis->value, $options);
        }
    }

    #[Test]
    #[DataProvider('modulRumahSakit')]
    public function modul_khusus_rumah_sakit_ditandai_benar(ModulKlinik $modul): void
    {
        $this->assertTrue($modul->isRumahSakitOnly());
    }

    /**
     * @return array<string, array{0: ModulKlinik}>
     */
    public static function modulRumahSakit(): array
    {
        return [
            'rawat inap' => [ModulKlinik::RAWAT_INAP],
            'bedah' => [ModulKlinik::BEDAH],
            'anastesi' => [ModulKlinik::ANASTESI],
            'obstetri' => [ModulKlinik::OBSTETRI],
            'ina cbg' => [ModulKlinik::INA_CBG],
            'berkas klaim' => [ModulKlinik::BERKAS_KLAIM],
            'asuhan keperawatan' => [ModulKlinik::ASUHAN_KEPERAWATAN],
            'kipi' => [ModulKlinik::KIPI],
        ];
    }

    #[Test]
    public function modul_inti_bukan_khusus_rumah_sakit(): void
    {
        foreach ([
            ModulKlinik::PENDAFTARAN,
            ModulKlinik::LABORATORIUM,
            ModulKlinik::RADIOLOGI,
            ModulKlinik::APOTEK,
            ModulKlinik::KASIR,
        ] as $modul) {
            $this->assertFalse(
                $modul->isRumahSakitOnly(),
                "Modul '{$modul->value}' seharusnya aktif di semua jenis fasilitas.",
            );
        }
    }

    #[Test]
    public function modul_gudang_tidak_ada_pada_klinik_pratam(): void
    {
        $pratam = array_merge(
            ModulKlinik::defaultAktif(),
            ModulKlinik::tambahanUntuk(JenisFasilitas::PRATAM->value),
        );

        $kode = array_map(static fn (ModulKlinik $m): string => $m->value, $pratam);

        $this->assertNotContains(ModulKlinik::GUDANG->value, $kode);
        $this->assertNotContains(ModulKlinik::INVENTARIS->value, $kode);
        $this->assertContains(ModulKlinik::LABORATORIUM->value, $kode);
    }

    #[Test]
    public function rumah_sakit_mendapat_seluruh_modul(): void
    {
        $rs = array_merge(
            ModulKlinik::defaultAktif(),
            ModulKlinik::tambahanUntuk(JenisFasilitas::RUMAH_SAKIT->value),
        );

        $kode = array_map(static fn (ModulKlinik $m): string => $m->value, $rs);

        $this->assertCount(count(ModulKlinik::cases()), array_unique($kode));
    }

    #[Test]
    public function puskesmas_mendapat_modul_program(): void
    {
        $puskesmas = array_merge(
            ModulKlinik::defaultAktif(),
            ModulKlinik::tambahanUntuk(JenisFasilitas::PUSKESMAS->value),
        );

        $kode = array_map(static fn (ModulKlinik $m): string => $m->value, $puskesmas);

        foreach (['kia', 'kb', 'imunisasi', 'gizi', 'kesling', 'surveilans', 'spm', 'pis_pk'] as $modul) {
            $this->assertContains($modul, $kode);
        }

        $this->assertNotContains(ModulKlinik::RAWAT_INAP->value, $kode);
    }

    #[Test]
    public function praktik_mandiri_hanya_modul_inti(): void
    {
        $mandiri = array_merge(
            ModulKlinik::defaultAktif(),
            ModulKlinik::tambahanUntuk(JenisFasilitas::MANDIRI->value),
        );

        $kode = array_map(static fn (ModulKlinik $m): string => $m->value, $mandiri);

        $this->assertCount(count(ModulKlinik::defaultAktif()), array_unique($kode));
        $this->assertNotContains(ModulKlinik::KIA->value, $kode);
    }

    #[Test]
    public function setiap_modul_memiliki_label(): void
    {
        foreach (ModulKlinik::cases() as $modul) {
            $this->assertNotSame('', $modul->label());
        }
    }

    #[Test]
    public function nilai_enum_modul_sesuai_dengan_nilai_enum_kelasnya(): void
    {
        foreach (ModulKlinik::cases() as $modul) {
            $this->assertSame($modul, ModulKlinik::from($modul->value));
        }
    }

    #[Test]
    public function jenis_fasilitas_tidak_boleh_kosong(): void
    {
        foreach (JenisFasilitas::cases() as $jenis) {
            $this->assertNotSame('', $jenis->value);
            $this->assertMatchesRegularExpression('/^[a-z_]+$/', $jenis->value);
        }
    }
}
