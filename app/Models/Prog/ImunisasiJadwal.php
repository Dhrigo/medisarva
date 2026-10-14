<?php

namespace App\Models\Prog;

use Database\Factories\Prog\ImunisasiJadwalFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Jadwal imunisasi acuan IDAI 2024 per vaksin dan dosis.
 */
class ImunisasiJadwal extends Model
{
    /** @use HasFactory<ImunisasiJadwalFactory> */
    use HasFactory;

    protected $table = 'imunisasi_jadwals';

    protected $fillable = [
        'vaksin',
        'dosis_ke',
        'usia_bulan_min',
        'combo_grup',
        'keterangan',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'dosis_ke' => 'integer',
            'usia_bulan_min' => 'integer',
        ];
    }

    protected static function newFactory(): ImunisasiJadwalFactory
    {
        return ImunisasiJadwalFactory::new();
    }
}
