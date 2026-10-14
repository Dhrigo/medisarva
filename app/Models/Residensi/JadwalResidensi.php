<?php

namespace App\Models\Residensi;

use Database\Factories\Residensi\JadwalResidensiFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Jadwal praktik residen per unit dan tanggal.
 */
class JadwalResidensi extends Model
{
    /** @use HasFactory<JadwalResidensiFactory> */
    use HasFactory;

    protected $table = 'residensi_jadwals';

    protected $fillable = [
        'residen_id',
        'pembimbing_id',
        'unit',
        'tanggal',
        'status',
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

    protected static function newFactory(): JadwalResidensiFactory
    {
        return JadwalResidensiFactory::new();
    }

    /**
     * @return HasMany<LogbookResidensi, $this>
     */
    public function logbooks(): HasMany
    {
        return $this->hasMany(LogbookResidensi::class, 'jadwal_id');
    }
}
