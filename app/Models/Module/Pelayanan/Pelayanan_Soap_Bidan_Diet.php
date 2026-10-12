<?php

namespace App\Models\Module\Pelayanan;

use Illuminate\Database\Eloquent\Model;

class Pelayanan_Soap_Bidan_Diet extends Model
{
    protected $table = 'pelayanan_soap_bidan_diets';

    protected $fillable = [
        'no_rawat',
        'nomor_rm',
        'nama',
        'seks',
        'penjamin',
        'tanggal_lahir',
        'jenis_diet',
        'jenis_diet_makanan',
        'jenis_diet_makanan_tidak',
    ];
}
