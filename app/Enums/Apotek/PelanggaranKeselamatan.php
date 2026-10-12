<?php

namespace App\Enums\Apotek;

/**
 * Pelanggaran keselamatan obat yang diperiksa sebelum kunjungan ditutup.
 *
 * Enam blok pertama adalah "enam validasi" dari SIMGOS di `KunjunganService.php`,
 * ditambah pemeriksaan tanggal yang di sana berjalan lebih dulu. Apps Clinic
 * membedakan mana yang boleh dilewati dan mana yang tidak, karena tidak semua
 * pelanggaran memiliki bobot keselamatan yang sama.
 */
enum PelanggaranKeselamatan: string
{
    case TanggalMelampauiPulang = 'tanggal_melampaui_pulang';
    case ItemTerduplikasi = 'item_terduplikasi';
    case StokTidakCukup = 'stok_tidak_cukup';
    case RestriksiHari = 'restriksi_hari';
    case RestriksiVariabel = 'restriksi_variabel';
    case RestriksiDimensi = 'restriksi_dimensi';
    case QtySisaLayanan = 'qty_sisa_layanan';
    case AsalResep = 'asal_resep';

    /**
     * Penanda yang setara dengan istilah SIMGOS agar laporan lama tetap terbaca.
     */
    public function kode(): string
    {
        return match ($this) {
            self::TanggalMelampauiPulang => 'TANGGAL',
            self::ItemTerduplikasi => 'DOUBLE_ITEM',
            self::StokTidakCukup => 'STOK',
            self::RestriksiHari => 'RETRIKSI_HARI',
            self::RestriksiVariabel => 'RETRIKSI_VARIABEL',
            self::RestriksiDimensi => 'RETRIKSI_DIMENSI',
            self::QtySisaLayanan => 'QTY_SISA',
            self::AsalResep => 'ASAL_RESEP',
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::TanggalMelampauiPulang => 'Tanggal tindakan melewati tanggal pulang',
            self::ItemTerduplikasi => 'Item terduplikasi di ruang yang sama',
            self::StokTidakCukup => 'Jumlah obat melebihi stok tersedia',
            self::RestriksiHari => 'Obat dibatasi pada hari pelayanan tertentu',
            self::RestriksiVariabel => 'Obat dibatasi berdasarkan variabel resep',
            self::RestriksiDimensi => 'Obat dibatasi berdasarkan jenis kelamin atau usia pasien',
            self::QtySisaLayanan => 'Jumlah melebihi sisa layanan yang tersedia',
            self::AsalResep => 'Asal resep tidak dikenali',
        };
    }

    /**
     * Apakah pelanggaran ini boleh dilewati oleh petugas berwenang?
     *
     * Pelanggaran yang berkaitan dengan kondisi fisik (stok, tanggal,
     * duplikasi) dan kewajiban legal prescribing tidak dapat dibenarkan
     * secara klinis. Restriksi hari dan restriksi variabel boleh dilewati
     * karena keduanya keputusan kebijakan farmasi yang dapat direview.
     */
    public function bypassable(): bool
    {
        return match ($this) {
            self::RestriksiHari, self::RestriksiVariabel, self::RestriksiDimensi => true,
            default => false,
        };
    }

    /**
     * Nama hari dalam bahasa Indonesia, indeks 1 (Senin) sampai 7 (Minggu).
     *
     * @return array<int, string>
     */
    public static function namaHari(): array
    {
        return [
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
            7 => 'Minggu',
        ];
    }
}
