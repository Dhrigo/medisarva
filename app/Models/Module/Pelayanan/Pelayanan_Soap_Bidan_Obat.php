<?php

namespace App\Models\Module\Pelayanan;

use Illuminate\Database\Eloquent\Model;

class Pelayanan_Soap_Bidan_Obat extends Model
{
    protected $table = 'pelayanan_soap_bidan_obats';

    protected $fillable = [
        'no_rawat',
        'nomor_rm',
        'nama',
        'seks',
        'penjamin',
        'tanggal_lahir',
        'penanda',
        'racikan_id',
        'nama_racikan',
        'nama_obat',
        'jumlah_diberikan',
        'instruksi',
        'signa',
        'signa_deskriptif',
        'signa_frekuensi_obat',
        'signa_frekuensi_hari',
        'signa_dosis',
        'signa_durasi',
        'signa_durasi_satuan',
        'satuan_gudang',
        'satuan_signa',
        'penggunaan',
        'dtd',
        'dtd_mode',
        'dtd_satuan',
    ];
}
