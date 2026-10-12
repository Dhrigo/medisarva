<?php

namespace App\Enums\Radiologi;

/**
 * Siklus hidup order radiologi.
 *
 * Mirip laboratorium pada umumnya, tetapi hasilnya berupa temuan dan action
 * yang ditulis radiolog, bukan angka yang dihitung sistem. Karena itu tidak
 * ada tahap "belum final" terpisah: hasil langsung dinilai oleh radiolog.
 */
enum StatusOrderRadiologi: string
{
    case Draf = 'draf';
    case Diverifikasi = 'diverifikasi';
    case SelesaiDibaca = 'selesai_dibaca';
    case Dibatalkan = 'dibatalkan';

    public function label(): string
    {
        return match ($this) {
            self::Draf => 'Draf',
            self::Diverifikasi => 'Diverifikasi',
            self::SelesaiDibaca => 'Selesai Dibaca',
            self::Dibatalkan => 'Dibatalkan',
        };
    }

    /**
     * Apakah transisi ke status tujuan diperbolehkan.
     *
     * Hasil yang telah dibaca tidak boleh kembali ke draf karena sudah menjadi
     * bagian rekam medik dan tidak jarang sudah dilihat dokter pengirim.
     */
    public function bolehKe(StatusOrderRadiologi $tujuan): bool
    {
        return match ($this) {
            self::Draf => in_array($tujuan, [self::Diverifikasi, self::Dibatalkan], true),
            self::Diverifikasi => in_array($tujuan, [self::SelesaiDibaca, self::Dibatalkan], true),
            self::SelesaiDibaca, self::Dibatalkan => false,
        };
    }

    public function sudahFinal(): bool
    {
        return $this === self::SelesaiDibaca;
    }
}
