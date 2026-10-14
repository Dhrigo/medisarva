<?php

namespace App\Models\Radio;

use Database\Factories\Radio\RadioterapiJadwalFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Jadwal fraksi radioterapi (eksternal, braki, nuklir) per pasien.
 */
class RadioterapiJadwal extends Model
{
    /** @use HasFactory<RadioterapiJadwalFactory> */
    use HasFactory;

    protected $table = 'radioterapi_jadwals';

    protected $fillable = [
        'pasien_id',
        'tanggal',
        'fraksi_ke',
        'dosis_gray',
        'jenis',
        'status',
        'catatan',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'fraksi_ke' => 'integer',
            'dosis_gray' => 'float',
        ];
    }

    protected static function newFactory(): RadioterapiJadwalFactory
    {
        return RadioterapiJadwalFactory::new();
    }
}
