<?php

namespace App\Models\Prog;

use Database\Factories\Prog\StpPenyakitFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Master penyakit STP/SKDR beserta ambang KLB-nya.
 */
class StpPenyakit extends Model
{
    /** @use HasFactory<StpPenyakitFactory> */
    use HasFactory;

    protected $table = 'stp_penyakits';

    protected $fillable = [
        'kode',
        'nama',
        'kategori',
        'klb_ambang',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'klb_ambang' => 'integer',
        ];
    }

    protected static function newFactory(): StpPenyakitFactory
    {
        return StpPenyakitFactory::new();
    }

    /**
     * @return HasMany<StpLaporan, $this>
     */
    public function laporans(): HasMany
    {
        return $this->hasMany(StpLaporan::class, 'penyakit_id');
    }
}
