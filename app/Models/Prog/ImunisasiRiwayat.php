<?php

namespace App\Models\Prog;

use Database\Factories\Prog\ImunisasiRiwayatFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Riwayat pemberian vaksin mengacu SIMGOS tabel imunisasi_vaksin.
 */
class ImunisasiRiwayat extends Model
{
    /** @use HasFactory<ImunisasiRiwayatFactory> */
    use HasFactory;

    protected $table = 'imunisasi_riwayats';

    protected $fillable = [
        'pasien_id',
        'jadwal_id',
        'vaksin',
        'dosis_ke',
        'tanggal',
        'usia_bulan',
        'merk',
        'no_batch',
        'tempat',
        'petugas',
        'reaksi',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'pasien_id' => 'integer',
            'jadwal_id' => 'integer',
            'dosis_ke' => 'integer',
            'tanggal' => 'date',
            'usia_bulan' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<ImunisasiJadwal, $this>
     */
    public function jadwal(): BelongsTo
    {
        return $this->belongsTo(ImunisasiJadwal::class, 'jadwal_id');
    }

    protected static function newFactory(): ImunisasiRiwayatFactory
    {
        return ImunisasiRiwayatFactory::new();
    }
}
