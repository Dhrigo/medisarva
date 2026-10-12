<?php

namespace App\Models\Module\Gudang;

use App\Traits\HasUserInput;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Stok_Inventaris_Klinik extends Model
{
    use HasFactory, HasUserInput;

    protected $table = 'stok_inventaris_klinik';

    protected $fillable = [
        'user_input',
        'kode_pembelian',
        'kode_barang',
        'nama_barang',
        'kategori_barang',
        'jenis_barang',
        'qty_barang',
        'harga_barang',
        'masa_akhir_penggunaan',
        'tanggal_pembelian',
        'detail_barang',
        'lokasi',
        'penanggung_jawab',
        'kondisi',
        'no_seri',
        'user_input_id',
        'user_input_name',
    ];
}
