<?php

namespace App\Models\Prog;

use Database\Factories\Prog\PisPkIndikatorFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu indikator IKS (IKS01..IKS12) milik satu keluarga PIS-PK.
 */
class PisPkIndikator extends Model
{
    /** @use HasFactory<PisPkIndikatorFactory> */
    use HasFactory;

    protected $table = 'pis_pk_indikators';

    protected $fillable = [
        'keluarga_id',
        'kode',
        'nilai',
        'berlaku',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'keluarga_id' => 'integer',
            'nilai' => 'boolean',
            'berlaku' => 'boolean',
        ];
    }

    protected static function newFactory(): PisPkIndikatorFactory
    {
        return PisPkIndikatorFactory::new();
    }

    /**
     * @return BelongsTo<PisPkKeluarga, $this>
     */
    public function keluarga(): BelongsTo
    {
        return $this->belongsTo(PisPkKeluarga::class, 'keluarga_id');
    }
}
