<?php

namespace App\Models\Module\Pelayanan;

use Illuminate\Database\Eloquent\Model;

class Pelayanan_Soap_Bidan_Icd extends Model
{
    protected $table = 'pelayanan_soap_bidan_icds';

    protected $fillable = [
        'no_rawat',
        'nomor_rm',
        'nama',
        'seks',
        'penjamin',
        'tanggal_lahir',
        'kode_icd10',
        'nama_icd10',
        'priority_icd10',
        'kode_icd9',
        'nama_icd9',
    ];

    public function icd10()
    {
        return $this->belongsTo(\App\Models\Module\Master\Data\Medis\Icd10::class, 'kode_icd10', 'kode');
    }
}
