<?php

namespace App\Models\Module\Gudang;

use App\Traits\HasUserInput;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Data_Barang_Keluar extends Model
{
    use HasFactory, HasUserInput;

    protected $table = 'data_barang_keluar';

    protected $fillable = [
        'user_input',
        'kode_request',
        'nama_klinik',
        'tanggal_request',
        'kode_obat_alkes',
        'nama_obat_alkes',
        'harga_dasar',
        'qty',
        'tanggal_terima_obat',
        'expired',
        'user_input_id',
        'user_input_name',
    ];
}
