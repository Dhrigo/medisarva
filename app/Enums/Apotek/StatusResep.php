<?php

namespace App\Enums\Apotek;

/**
 * Siklus hidup resep.
 *
 * Resep baru lahir sebagai draf dan belum pernah bisa diblokir gerbang
 * keselamatan; gate baru berjalan saat verifikasi. Ini meniru SIMGOS yang
 * hanya menegakkan aturan saat episode ditutup, bukan saat resep ditulis.
 */
enum StatusResep: string
{
    case Draf = 'draf';
    case Diverifikasi = 'diverifikasi';
    case Dibatalkan = 'dibatalkan';

    public function label(): string
    {
        return match ($this) {
            self::Draf => 'Draf',
            self::Diverifikasi => 'Diverifikasi',
            self::Dibatalkan => 'Dibatalkan',
        };
    }

    /**
     * Apakah transisi ke status tujuan diperbolehkan dari status sekarang.
     */
    public function bolehKe(StatusResep $tujuan): bool
    {
        return match ($this) {
            self::Draf => in_array($tujuan, [self::Diverifikasi, self::Dibatalkan], true),
            self::Diverifikasi => $tujuan === self::Dibatalkan,
            self::Dibatalkan => false,
        };
    }
}
