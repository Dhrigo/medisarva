<?php

namespace App\Models\Module\Pemdaftaran;

use App\Models\Module\Pasien\Pasien;
use Illuminate\Database\Eloquent\Model;

class Antrian_Pasien extends Model
{
    // Pastikan nama tabel sesuai dengan database
    protected $table = 'antrian__pasiens';

    protected $fillable = [
        'pasien_id',
        'prefix',
        'nomor',
        'tanggal',
    ];

    /**
     * Relasi ke pasien
     */
    public function pasien()
    {
        return $this->belongsTo(Pasien::class, 'pasien_id', 'id');
    }
}
