<?php

namespace App\Models\Icu;

use App\Models\Operasional\LayananKhusus;
use Database\Factories\Icu\IcuPenilaianFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Penilaian kondisi pasien ICU; kategori dihitung server dari skor.
 */
class IcuPenilaian extends Model
{
    /** @use HasFactory<IcuPenilaianFactory> */
    use HasFactory;

    protected $table = 'icu_penilaians';

    protected $fillable = [
        'layanan_id',
        'pasien_id',
        'tanggal',
        'ventilator',
        'skor',
        'kategori',
        'catatan',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'ventilator' => 'boolean',
            'skor' => 'integer',
        ];
    }

    protected static function newFactory(): IcuPenilaianFactory
    {
        return IcuPenilaianFactory::new();
    }

    /**
     * @return BelongsTo<LayananKhusus, $this>
     */
    public function layanan(): BelongsTo
    {
        return $this->belongsTo(LayananKhusus::class, 'layanan_id');
    }
}
