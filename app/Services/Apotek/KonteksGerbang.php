<?php

namespace App\Services\Apotek;

use Carbon\CarbonImmutable;

/**
 * Seluruh masukan yang dibutuhkan gerbang keselamatan untuk satu episode.
 *
 * Konteks dikumpulkan lebih dulu agar aturan keselamatan tetap murni dan dapat
 * diuji tanpa database. Adapter yang membaca tabel klinik hanya berkewajiban
 * merangkai objek ini.
 */
final readonly class KonteksGerbang
{
    /**
     * @param  CarbonImmutable  $tanggalTindakan  Tanggal tindakan atau pemberian obat.
     * @param  CarbonImmutable|null  $tanggalPulang  Tanggal pulang pasien, null bila tidak inap.
     * @param  list<ItemResep>  $items  Baris resep yang akan diperiksa.
     * @param  array<string, float>  $stok  Stok tersedia per kode barang.
     * @param  array<string, list<int>>  $restriksiHari  Kode barang ke daftar hari yang diizinkan (1=Senin).
     * @param  array<string, array{formularium?: int, diagnosis?: list<string>, dpjp?: list<string>}>  $restriksiVariabel
     *                                                                                                                     Kode barang ke syarat variabel yang harus dipenuhi.
     * @param  int  $formulariumResep  Tingkat formularium resep: 1, 2, atau 3.
     * @param  list<string>  $diagnosis  Kode diagnosis pada episode.
     * @param  list<string>  $dpjp  Kode dokter penanggung jawab pasien.
     * @param  list<string>  $asalResepSah  Daftar asal resep yang diakui instalasi ini.
     * @param  int|null  $usiaPasien  Usia pasien penerima resep, null bila tidak diketahui.
     * @param  string|null  $jenisKelaminPasien  L atau P dari pasien identik.
     * @param  array<string, array{dimensi?: string, jenis_kelamin?: string, usia_min?: int|null, usia_max?: int|null}>  $restriksiDimensi
     *                                                                                                                                      Kode barang ke syarat dimensi jenis kelamin/usia.
     */
    public function __construct(
        public CarbonImmutable $tanggalTindakan,
        public ?CarbonImmutable $tanggalPulang,
        public array $items,
        public array $stok = [],
        public array $restriksiHari = [],
        public array $restriksiVariabel = [],
        public int $formulariumResep = 3,
        public array $diagnosis = [],
        public array $dpjp = [],
        public array $asalResepSah = ['P', 'I', 'AP1'],
        public ?int $usiaPasien = null,
        public ?string $jenisKelaminPasien = null,
        public array $restriksiDimensi = [],
    ) {}

    /**
     * Hari pelayanan dalam format ISO-8601: 1 (Senin) sampai 7 (Minggu).
     */
    public function hariPelayanan(): int
    {
        return $this->tanggalTindakan->dayOfWeekIso;
    }
}
