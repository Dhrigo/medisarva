<?php

namespace App\Models\Transplantasi;

use Database\Factories\Transplantasi\AntrianTransplantasiFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Antrean penerima organ transplantasi.
 */
class AntrianTransplantasi extends Model
{
    /** @use HasFactory<AntrianTransplantasiFactory> */
    use HasFactory;

    protected $table = 'transplantasi_antrians';

    protected $fillable = [
        'pasien_id',
        'organ',
        'gol_darah',
        'tanggal_daftar',
        'status',
        'prioritas',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_daftar' => 'date',
            'prioritas' => 'integer',
        ];
    }

    protected static function newFactory(): AntrianTransplantasiFactory
    {
        return AntrianTransplantasiFactory::new();
    }
}
