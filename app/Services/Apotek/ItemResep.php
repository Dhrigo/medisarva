<?php

namespace App\Services\Apotek;

/**
 * Satu baris resep yang akan diperiksa gerbang keselamatan.
 *
 * Objek ini immutable karena menjadi masukan bagi keputusan menentukan boleh
 * atau tidaknya obat diberikan kepada pasien. Nilai yang bisa berubah setelah
 * pemeriksaan dimulai akan membuat hasil gerbang tidak konsisten.
 */
final readonly class ItemResep
{
    /**
     * @param  int  $ruangId  Ruang pelayanan. Item identik di ruang berbeda bukan duplikasi.
     * @param  float  $qty  Jumlah yang diminta dalam satuan UCI.
     * @param  string|null  $asalResep  Asal resep yang sah, misalnya 'P', 'I', 'AP1'.
     * @param  float|null  $sisaLayanan  Sisa layanan yang masih boleh dipotong.
     */
    public function __construct(
        public int $id,
        public string $nama,
        public string $kodeBarang,
        public int $ruangId,
        public float $qty,
        public string $satuan = '',
        public ?string $asalResep = null,
        public ?float $sisaLayanan = null,
    ) {}

    /**
     * Kunci duplikasi: barang yang sama di ruang yang sama dianggap satu.
     */
    public function kunciDuplikasi(): string
    {
        return $this->ruangId.'|'.mb_strtolower(trim($this->nama));
    }

    public function qtyTerformat(): string
    {
        $teks = number_format($this->qty, 4, '.', '');

        return str_contains($teks, '.') ? rtrim(rtrim($teks, '0'), '.') : $teks;
    }
}
