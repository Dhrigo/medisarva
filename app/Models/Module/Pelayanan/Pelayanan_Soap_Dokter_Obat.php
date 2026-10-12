<?php

namespace App\Models\Module\Pelayanan;

use App\Traits\HasUserInput;
use Illuminate\Database\Eloquent\Model;

class Pelayanan_Soap_Dokter_Obat extends Model
{
    use HasUserInput;

    protected $table = 'pelayanan_soap_dokter_obats';

    protected $fillable = [
        'user_input',
        'nomor_rm',
        'nama',
        'no_rawat',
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
    ];

    public function pelayanan()
    {
        return $this->belongsTo(Pelayanan_Soap_Dokter::class, 'no_rawat', 'no_rawat');
    }
}
