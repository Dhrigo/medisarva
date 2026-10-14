<?php

namespace App\Enums;

use App\Models\Settings\Setting_Fasilitas;

/**
 * Tingkat fasilitas yang ditangani satu instalasi Apps Klinik.
 *
 * Satu instalasi hanya menjalankan satu jenis fasilitas. Modul yang tidak
 * relevan untuk jenis tersebut disembunyikan secara otomatis oleh
 * {@see Setting_Fasilitas}.
 */
enum JenisFasilitas: string
{
    /** Klinik Pratam — layanan dasar, tanpa rawat inap dan bedah. */
    case PRATAM = 'pratam';

    /** Klinik Utama — layanan rujukan++, masih tanpa rawat inap dan bedah. */
    case UTAMA = 'utama';

    /** Rumah Sakit — termasuk rawat inap, bedah, obstetri, dan INA-CBG. */
    case RUMAH_SAKIT = 'rumah_sakit';

    /** Puskesmas — kuratif dasar plus program KIA, KB, imunisasi, gizi, kesling, surveilans. */
    case PUSKESMAS = 'puskesmas';

    /** Praktik Mandiri — kunjungan ringan satu dokter/bidan tanpa program wilayah. */
    case MANDIRI = 'mandiri';

    /**
     * @return array<string, string>
     */
    public function label(): string
    {
        return match ($this) {
            self::PRATAM => 'Klinik Pratam',
            self::UTAMA => 'Klinik Utama',
            self::RUMAH_SAKIT => 'Rumah Sakit',
            self::PUSKESMAS => 'Puskesmas',
            self::MANDIRI => 'Praktik Mandiri',
        };
    }

    /**
     * Fasilitas ini tidak boleh menjalankan modul rawat inap maupun bedah.
     */
    public function supportsInap(): bool
    {
        return $this === self::RUMAH_SAKIT;
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $case): array => [$case->value => $case->label()])
            ->all();
    }
}
