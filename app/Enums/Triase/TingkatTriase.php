<?php

namespace App\Enums\Triase;

/**
 * Tingkat triase dewasa menurut sistim nasional.
 *
 * Nama dibuat sesuai istilah SIMGOS agar petugas yang sudah terbiasa tidak perlu
 * mempelajari istilah baru. Enam tingkat menurun: resusitasi paling genting,
 * doa paling ringan.
 *
 * Apps Klinik menambahkan yang tidak ada di SIMGOS: rumus skor dan aturan
 * kesesuaian tingkat dengan kriteria yang diperiksa di server, bukan diisi
 * manual.
 */
enum TingkatTriase: string
{
    case Resusitasi = 'resusitasi';
    case Emergency = 'emergency';
    case Urgent = 'urgent';
    case LessUrgent = 'less_urgent';
    case NonUrgent = 'non_urgent';
    case Doa = 'doa';

    public function label(): string
    {
        return match ($this) {
            self::Resusitasi => 'Resusitasi',
            self::Emergency => 'Emergency',
            self::Urgent => 'Urgent',
            self::LessUrgent => 'Less Urgent',
            self::NonUrgent => 'Non Urgent',
            self::Doa => 'Doa',
        };
    }

    public function warna(): string
    {
        return match ($this) {
            self::Resusitasi => 'merah',
            self::Emergency => 'oranye',
            self::Urgent => 'kuning',
            self::LessUrgent => 'hijau',
            self::NonUrgent => 'biru',
            self::Doa => 'abu',
        };
    }

    public function bobot(): int
    {
        return match ($this) {
            self::Resusitasi => 6,
            self::Emergency => 5,
            self::Urgent => 4,
            self::LessUrgent => 3,
            self::NonUrgent => 2,
            self::Doa => 1,
        };
    }

    public function lebihPrioritasDari(self $lainnya): bool
    {
        return $this->bobot() > $lainnya->bobot();
    }
}
