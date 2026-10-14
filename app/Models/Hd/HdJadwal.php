<?php

namespace App\Models\Hd;

use App\Models\Operasional\LayananKhusus;
use Database\Factories\Hd\HdJadwalFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Jadwal sesi hemodialisa per pasien per tanggal.
 */
class HdJadwal extends Model
{
    /** @use HasFactory<HdJadwalFactory> */
    use HasFactory;

    protected $table = 'hd_jadwals';

    protected $fillable = [
        'pasien_id',
        'layanan_id',
        'tanggal',
        'sesi',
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
            'sesi' => 'integer',
        ];
    }

    protected static function newFactory(): HdJadwalFactory
    {
        return HdJadwalFactory::new();
    }

    /**
     * @return BelongsTo<LayananKhusus, $this>
     */
    public function layanan(): BelongsTo
    {
        return $this->belongsTo(LayananKhusus::class, 'layanan_id');
    }
}
