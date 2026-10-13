<?php

namespace App\Enums;

/**
 * Jenis perawatan pada pendaftaran (meniru referensi `perawatan` SIMGOS).
 *
 * Baru: rawat inap, IGD/gawat darurat, dan ranap kebidanan — tiga jalur
 * yang sebelumnya 'komentar' dan tidak bisa dipilih dari UI pendaftaran.
 */
enum JenisPerawatan: string
{
    case RAWAT_JALAN = 'rawat_jalan';

    case RAWAT_INAP = 'rawat_inap';

    /** Pendaftaran IGD; kunjungan wajib polih triase. */
    case IGD = 'igd';

    /** Promotif & preventif (berkas kesehatan, kedaluwarsa per aktivitas). */
    case PROMOTIF_PREVENTIF = 'promotif_preventif';

    /** Rawat inap kebidanan (obstetri) — aktif di instalasi rumah sakit. */
    case RANAP_KEBIDANAN = 'ranap_kebidanan';

    public function label(): string
    {
        return match ($this) {
            self::RAWAT_JALAN => 'Rawat Jalan',
            self::RAWAT_INAP => 'Rawat Inap',
            self::IGD => 'IGD / Gawat Darurat',
            self::PROMOTIF_PREVENTIF => 'Promotif / Preventif',
            self::RANAP_KEBIDANAN => 'Rawat Inap Kebidanan',
        };
    }

    /**
     * Halaman tujuan setelah pendaftaran tersimpan — sambungan alur:
     * rawat inap menuju penugasan tempat tidur, IGD menuju triase,
     * ranap kebidanan menuju catatan persalinan.
     */
    public function tujuanSetelahDaftar(): string
    {
        return match ($this) {
            self::RAWAT_INAP => '/rawat-inap/tempat-tidur',
            self::IGD => '/igd/triase',
            self::RANAP_KEBIDANAN => '/obstetri/persalinan',
            default => '/pendaftaran',
        };
    }

    /**
     * Terima nilai lama (evin char aplikasi lama) dan normalisasi.
     */
    public static function dariNilai(?string $nilai): ?self
    {
        $nilai = strtolower(trim((string) $nilai));

        return match ($nilai) {
            'rawat jalan', 'rawat_jalan', 'rj' => self::RAWAT_JALAN,
            'rawat inap', 'rawat_inap', 'ranap' => self::RAWAT_INAP,
            'igd', 'gawat darurat' => self::IGD,
            'promotif preventif', 'promotif_preventif', 'promotif' => self::PROMOTIF_PREVENTIF,
            'rawat inap kebidanan', 'ranap_kebidanan', 'kebidanan' => self::RANAP_KEBIDANAN,
            default => null,
        };
    }

    /**
     * Daftar pilihan untuk select.
     *
     * @return list<array{id: string, nama: string}>
     */
    public static function options(): array
    {
        return array_map(
            static fn (self $jenis): array => ['id' => $jenis->value, 'nama' => $jenis->label()],
            self::cases(),
        );
    }
}
