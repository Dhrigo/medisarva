<?php

namespace App\Models\Module\Anjungan;

use App\Models\Module\Master\Data\Medis\Poli;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu aksi pemanggilan di anjungan mandiri (loket, poli, apotek, lab).
 */
class Aksi extends Model
{
    protected $table = 'anjungan_aksis';

    protected $fillable = [
        'kode_panggil',
        'no_rm',
        'nama_pasien',
        'poli_id',
        'jenis',
        'status',
        'antrian',
        'tanggal',
        'waktu_dipanggil',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'waktu_dipanggil' => 'datetime',
        ];
    }

    public function poli(): BelongsTo
    {
        return $this->belongsTo(Poli::class, 'poli_id', 'id');
    }
}
