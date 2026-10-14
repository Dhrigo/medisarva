<?php

namespace App\Models\Operasional;

use Database\Factories\Operasional\JenazahFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Penitipan jenazah sampai serah terima atau pemakaman.
 */
class Jenazah extends Model
{
    /** @use HasFactory<JenazahFactory> */
    use HasFactory;

    protected $table = 'jenazahs';

    protected $fillable = [
        'nama',
        'no_rm',
        'tanggal_masuk',
        'tanggal_keluar',
        'status',
        'penanggung_jawab',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_masuk' => 'datetime',
            'tanggal_keluar' => 'datetime',
        ];
    }

    protected static function newFactory(): JenazahFactory
    {
        return JenazahFactory::new();
    }
}
