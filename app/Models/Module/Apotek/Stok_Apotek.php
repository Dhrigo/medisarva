<?php

namespace App\Models\Module\Apotek;

use Illuminate\Database\Eloquent\Model;

class Stok_Apotek extends Model
{
    protected $table = 'stok_apoteks';

    protected $fillable = [
        'kode_obat',
        'nama_obat',
        'qty',
        'satuan',
        'expired',
        'user_input',
    ];
}
