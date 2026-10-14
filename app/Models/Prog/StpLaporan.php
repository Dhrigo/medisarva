<?php

namespace App\Models\Prog;

use Database\Factories\Prog\StpLaporanFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Laporan mingguan STP per penyakit: suspek/konfirmasi + penanda KLB.
 */
class StpLaporan extends Model
{
    /** @use HasFactory<StpLaporanFactory> */
    use HasFactory;

    protected $table = 'stp_laporans';

    protected $fillable = [
        'penyakit_id',
        'tahun',
        'minggu_ke',
        'suspek',
        'konfirmasi',
        'klb',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'penyakit_id' => 'integer',
            'tahun' => 'integer',
            'minggu_ke' => 'integer',
            'suspek' => 'integer',
            'konfirmasi' => 'integer',
            'klb' => 'boolean',
        ];
    }

    protected static function newFactory(): StpLaporanFactory
    {
        return StpLaporanFactory::new();
    }

    /**
     * @return BelongsTo<StpPenyakit, $this>
     */
    public function penyakit(): BelongsTo
    {
        return $this->belongsTo(StpPenyakit::class, 'penyakit_id');
    }
}
