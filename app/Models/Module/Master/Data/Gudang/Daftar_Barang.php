<?php

namespace App\Models\Module\Master\Data\Gudang;

use App\Models\Module\Gudang\Stok_Obat_Klinik;
use App\Traits\HasUserInput;
use Illuminate\Database\Eloquent\Model;

class Daftar_Barang extends Model
{
    use HasUserInput;

    protected $table = 'daftar_barang';

    protected $fillable = [
        'user_input',
        'kode',
        'nama',
        'jenis_barang',
        'nama_dagang',
        'deskripsi',
        'jenis_inventaris',
        'satuan',
        'jenis_formularium',
        'kfa_kode',
        'nama_industri',
        'satuan_kecil',
        'nilai_satuan_kecil',
        'satuan_sedang',
        'nilai_satuan_sedang',
        'satuan_besar',
        'nilai_satuan_besar',
        'penyimpanan',
        'barcode',
        'gudang_kategori',
        'jenis_obat',
        'jenis_generik',
        'merek',
        'bentuk_obat',
        'bhp',
        'stok_minimal',
    ];

    /**
     * Relasi ke Stok Obat Klinik
     * daftar_barang.kode = stok_obat_klinik.kode_obat_alkes
     */
    public function stokObatKlinik()
    {
        return $this->hasMany(Stok_Obat_Klinik::class, 'kode_obat_alkes', 'kode');
    }
}
