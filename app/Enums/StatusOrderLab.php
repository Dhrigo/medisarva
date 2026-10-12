<?php

namespace App\Enums;

/**
 * Status order pemeriksaan laboratorium.
 *
 * Alur: DRAF -> DIKIRIM -> SEDANG_DIPROSES -> SELESAI (dibatalkan kapan saja
 * sebelum selesai). Hasil tidak boleh difinalkan sebelum order SELESAI.
 *
 * Referensi: SIMGOS memakai referensi JENIS=31 pada `master.referensi` untuk
 * status order dan JENIS=208 untuk status hasil (Belum Ada Hasil / Belum Final
 * Hasil / Sudah Final Hasil).
 */
enum StatusOrderLab: string
{
    /** Order baru disusun dokter, belum dikirim ke laboratorium. */
    case DRAF = 'draft';

    /** Order sudah dikirim ke laboratorium, menunggu spesimen. */
    case DIKIRIM = 'dikirim';

    /** Laboratorium sedang memproses hasil. */
    case SEDANG_DIPROSES = 'sedang_diproses';

    /** Semua hasil sudah final dan dikirim ke dokter. */
    case SELESAI = 'selesai';

    /** Order dibatalkan oleh dokter. */
    case DIBATALKAN = 'dibatalkan';

    public function label(): string
    {
        return match ($this) {
            self::DRAF => 'Draf',
            self::DIKIRIM => 'Dikirim',
            self::SEDANG_DIPROSES => 'Sedang Diproses',
            self::SELESAI => 'Selesai',
            self::DIBATALKAN => 'Dibatalkan',
        };
    }

    /**
     * Apakah order sudah tidak bisa diubah lagi.
     */
    public function final(): bool
    {
        return $this === self::SELESAI || $this === self::DIBATALKAN;
    }

    /**
     * Urutan alur untuk validasi perpindahan status.
     *
     * @return list<self>
     */
    public static function alur(): array
    {
        return [self::DRAF, self::DIKIRIM, self::SEDANG_DIPROSES, self::SELESAI];
    }

    /**
     * Apakah perpindahan dari status ini ke $tujuan diperbolehkan.
     *
     * Perpindahan Mundur diizinkan (mis. dikembalikan untuk koreksi) selama
     * order belum final. Pembatalan boleh dari status mana pun sebelum final.
     */
    public function bolehKe(self $tujuan): bool
    {
        if ($this === $tujuan) {
            return true;
        }

        if ($this->final()) {
            return false;
        }

        if ($tujuan === self::DIBATALKAN) {
            return true;
        }

        $urutan = array_map(static fn (self $s): string => $s->value, self::alur());
        $dari = array_search($this, self::alur(), true);
        $ke = array_search($tujuan, self::alur(), true);

        if ($dari === false || $ke === false) {
            return false;
        }

        // Melompat maju diperbolehkan (langsung Selesai), mundur hanya satu langkah.
        if ($ke > $dari) {
            return true;
        }

        return $ke === $dari - 1;
    }
}
