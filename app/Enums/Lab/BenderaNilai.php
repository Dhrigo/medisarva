<?php

namespace App\Enums\Lab;

use App\Services\Lab\PenilaiNilaiLab;

/**
 * Status interpretasi hasil laboratorium terhadap rentang rujukan.
 *
 * SIMGOS menyimpan rentang rujukan sebagai teks bebas pada `NILAI_NORMAL`
 * sehingga sistem tidak dapat menentukan apakah hasil abnormal. Selain itu
 * kolom `EWSS`/`PEWSS` diisi dari frontend tanpa dihitung ulang di server.
 * Apps Clinic menghitung bendera ini di server setiap kali hasil disimpan,
 * memakai {@see PenilaiNilaiLab}.
 */
enum BenderaNilai: string
{
    case RENDAH = 'rendah';
    case NORMAL = 'normal';
    case TINGGI = 'tinggi';
    case KRITIS_RENDAH = 'kritis_rendah';
    case KRITIS_TINGGI = 'kritis_tinggi';

    /**
     * Apakah hasil berada di luar rentang normal.
     */
    public function abnormal(): bool
    {
        return $this !== self::NORMAL;
    }

    /**
     * Apakah hasil berada pada ambang kritis sehingga perlu verifikasi segera.
     *
     * Nilai kritis wajib dikonfirmasi dokter sebelum MANAPILKAN ke pasien
     * sesuai prosedur keselamatan pasien.
     */
    public function kritis(): bool
    {
        return $this === self::KRITIS_RENDAH || $this === self::KRITIS_TINGGI;
    }

    /**
     * Warna tampilan pada antarmuka.
     */
    public function warna(): string
    {
        return match ($this) {
            self::NORMAL => 'text-emerald-600',
            self::RENDAH, self::TINGGI => 'text-amber-600',
            self::KRITIS_RENDAH, self::KRITIS_TINGGI => 'text-red-600 font-semibold',
        };
    }

    /**
     * Label yang ditampilkan pada hasil.
     */
    public function label(): string
    {
        return match ($this) {
            self::RENDAH => 'Rendah',
            self::NORMAL => 'Normal',
            self::TINGGI => 'Tinggi',
            self::KRITIS_RENDAH => 'Kritis Rendah',
            self::KRITIS_TINGGI => 'Kritis Tinggi',
        };
    }
}
