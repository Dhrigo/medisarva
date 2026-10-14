<?php

namespace App\Models\RawatInap;

use Database\Factories\RawatInap\MutasiRuangFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Catatan perpindahan kamar rawat inap.
 */
class MutasiRuang extends Model
{
    /** @use HasFactory<MutasiRuangFactory> */
    use HasFactory;

    protected $table = 'mutasi_ruangs';

    protected $fillable = [
        'pendaftaran_id',
        'pasien_id',
        'kamar_asal',
        'kamar_tujuan',
        'kelas_asal',
        'kelas_tujuan',
        'tanggal',
        'alasan',
        'dibuat_oleh',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
        ];
    }

    protected static function newFactory(): MutasiRuangFactory
    {
        return MutasiRuangFactory::new();
    }
}
