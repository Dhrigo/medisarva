<?php

namespace App\Enums;

/**
 * Jenis kelamin pasien.
 *
 * SIMGOS menyimpan jenis kelamin pada tabel `bpjs.peserta` dengan kolom
 * `sex enum('L','P')`, tetapi tabel `master.pasien` lokal tidak memilikinya
 * sehingga rujukan laboratorium per gender tidak dapat dihitung. Apps Clinic
 * memakai kode huruf yang sama agar konsisten dengan BPJS P-Care.
 */
enum JenisKelamin: string
{
    case LAKI_LAKI = 'L';
    case PEREMPUAN = 'P';

    public function label(): string
    {
        return match ($this) {
            self::LAKI_LAKI => 'Laki-laki',
            self::PEREMPUAN => 'Perempuan',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return [
            self::LAKI_LAKI->value => self::LAKI_LAKI->label(),
            self::PEREMPUAN->value => self::PEREMPUAN->label(),
        ];
    }
}
