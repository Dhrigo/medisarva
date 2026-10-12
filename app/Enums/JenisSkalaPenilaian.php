<?php

namespace App\Enums;

/**
 * Daftar skala penilaian yang dibangun satu-tabel (MDI).
 *
 * SIMGOS memisahkan 12+ tabel penilaian_* (N-40). Apps Klinik menyatukannya
 * lewat `jenis_skala`. Daftar pertama berangkat dari 12 skala yang sudah
 * terpetakan pada analisis N-40; nilai lain dapat ditambah.
 */
enum JenisSkalaPenilaian: int
{
    case MORSE = 1;
    case BARTHEL = 2;
    case BARTHEL_MODIFIKASI = 3;
    case DEKUBITUS = 4;
    case EPFRA = 5;
    case GETUP_AND_GO = 6;
    case GRACE_RISK = 7;
    case KILLIP = 8;
    case HUMPTY_DUMPTY = 9;
    case TUMOR = 10;
    case NYERI = 11;
    case BALANCE_CAIRAN = 12;

    public function label(): string
    {
        return match ($this) {
            self::MORSE => 'Skala Morse Fall Risk',
            self::BARTHEL => 'Barthel Index',
            self::BARTHEL_MODIFIKASI => 'Barthel Index Modifikasi',
            self::DEKUBITUS => 'Skala Dekubitus',
            self::EPFRA => 'EPFRA',
            self::GETUP_AND_GO => 'Get Up and Go',
            self::GRACE_RISK => 'GRACE Risk Score',
            self::KILLIP => 'Killip Class',
            self::HUMPTY_DUMPTY => 'Skala Humpty Dumpty',
            self::TUMOR => 'Penilaian Tumor',
            self::NYERI => 'Skala Nyeri',
            self::BALANCE_CAIRAN => 'Balance Cairan',
        };
    }
}
