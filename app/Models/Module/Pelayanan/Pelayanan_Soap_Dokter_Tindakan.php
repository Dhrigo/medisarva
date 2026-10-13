<?php

namespace App\Models\Module\Pelayanan;

use App\Models\Module\Apotek\Apotek;
use App\Models\Module\Master\Data\Medis\Tindakan;
use App\Traits\HasUserInput;
use Illuminate\Database\Eloquent\Model;

class Pelayanan_Soap_Dokter_Tindakan extends Model
{
    use HasUserInput;

    protected $table = 'pelayanan_soap_dokter_tindakans';

    protected $fillable = [
        'user_input',
        'nomor_rm',
        'nama',
        'no_rawat',
        'seks',
        'penjamin',
        'tanggal_lahir',
        'kode_tindakan',
        'jenis_tindakan',
        'kategori_tindakan',
        'jenis_pelaksana',
        'harga',
        'sumber_tarif',
        'nomor_sk',
        'tanggal_sk',
        'status_kasir',
    ];

    public function apotek()
    {
        return $this->belongsTo(Apotek::class, 'no_rawat', 'no_rawat');
    }

    public function cek_resep()
    {
        return $this->belongsTo(Pelayanan_Soap_Dokter_Obat::class, 'no_rawat', 'no_rawat');
    }

    public function data_soap()
    {
        return $this->belongsTo(Pelayanan_Soap_Dokter::class, 'no_rawat', 'no_rawat');
    }

    public function tindakan()
    {
        return $this->belongsTo(Tindakan::class, 'kode_tindakan', 'kode');
    }
}
