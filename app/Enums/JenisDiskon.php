<?php

namespace App\Enums;

/**
 * Jenis diskon pada tagihan.
 *
 * Mengikuti pembagian SIMGOS (getTotalDiskon, getTotalDiskonAdministrasi,
 * getTotalDiskonDokter, getTotalDiskonSarana, getTotalDiskonParamedis) agar
 * laporan keuangan tetap dapat dipisahkan per sumber pengurang.
 */
enum JenisDiskon: string
{
    /** Diskon umum oleh apotek/kasir. */
    case UMUM = 'umum';

    /** Diskon administrasi oleh Manajemen (biaya admin, registrasi). */
    case ADMINISTRASI = 'administrasi';

    /** Diskon yang diberi dokter atas jasa pribadinya. */
    case DOKTER = 'dokter';

    /** Diskon atas komponen sarana (alkes, kamar). */
    case SARANA = 'sarana';

    /** Diskon yang ditanggung kabupaten/paramedis. */
    case PARAMEDIS = 'paramedis';

    public function label(): string
    {
        return match ($this) {
            self::UMUM => 'Umum',
            self::ADMINISTRASI => 'Administrasi',
            self::DOKTER => 'Dokter',
            self::SARANA => 'Sarana',
            self::PARAMEDIS => 'Paramedis',
        };
    }
}
