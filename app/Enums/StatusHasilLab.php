<?php

namespace App\Enums;

use App\Enums\Lab\BenderaNilai;

/**
 * Status hasil per parameter laboratorium.
 *
 * Setiap hasil wajib melalui tahap verifikasi sebelum dapat dilihat pasien.
 * Hasil kritis (lihat {@see BenderaNilai::kritis()}) mendapat
 * penandaan tambahan.
 */
enum StatusHasilLab: string
{
    /** Hasil belum diisi oleh laboran. */
    case BELUM_ADA = 'belum_ada';

    /** Hasil sudah diisi tetapi belum diverifikasi. */
    case BELUM_FINAL = 'belum_final';

    /** Hasil sudah diverifikasi dan boleh dilihat. */
    case SUDAH_FINAL = 'sudah_final';

    /** Hasil tidak dapat dibaca karena tidak valid. */
    case TIDAK_VALID = 'tidak_valid';

    public function label(): string
    {
        return match ($this) {
            self::BELUM_ADA => 'Belum Ada Hasil',
            self::BELUM_FINAL => 'Belum Final',
            self::SUDAH_FINAL => 'Sudah Final',
            self::TIDAK_VALID => 'Tidak Valid',
        };
    }

    /**
     * Apakah hasil sudah boleh dibaca pasien.
     */
    public function bolehDibaca(): bool
    {
        return $this === self::SUDAH_FINAL;
    }

    /**
     * Apakah hasil sudah tidak bisa diubah.
     */
    public function final(): bool
    {
        return $this === self::SUDAH_FINAL || $this === self::TIDAK_VALID;
    }

    /**
     * Warna badge pada antarmuka.
     */
    public function warna(): string
    {
        return match ($this) {
            self::BELUM_ADA => 'bg-gray-100 text-gray-600',
            self::BELUM_FINAL => 'bg-amber-100 text-amber-700',
            self::SUDAH_FINAL => 'bg-emerald-100 text-emerald-700',
            self::TIDAK_VALID => 'bg-red-100 text-red-700',
        };
    }
}
