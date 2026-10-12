<?php

namespace App\Models\Module\Gudang;

use App\Traits\HasUserInput;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Stok_Penyesuaian extends Model
{
    use HasFactory, HasUserInput;

    protected $table = 'stok_penyesuaians';

    protected $fillable = [
        'user_input',
        'kode_obat',
        'nama_obat',
        'qty_sebelum',
        'qty_mutasi',
        'qty_sesudah',
        'jenis_penyesuaian',
        'alasan',
        'jenis_gudang',
        'user_input_name',
    ];
}
