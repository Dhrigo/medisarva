<?php

namespace App\Models\Prog;

use Database\Factories\Prog\PisPkKeluargaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Keluarga PIS-PK beserta 12 indikator IKS-nya.
 */
class PisPkKeluarga extends Model
{
    /** @use HasFactory<PisPkKeluargaFactory> */
    use HasFactory;

    protected $table = 'pis_pk_keluargas';

    protected $fillable = [
        'no_kk',
        'alamat',
        'jml_anggota',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jml_anggota' => 'integer',
        ];
    }

    protected static function newFactory(): PisPkKeluargaFactory
    {
        return PisPkKeluargaFactory::new();
    }

    /**
     * @return HasMany<PisPkIndikator, $this>
     */
    public function indikators(): HasMany
    {
        return $this->hasMany(PisPkIndikator::class, 'keluarga_id');
    }
}
