<?php

namespace App\Models\Prog;

use Database\Factories\Prog\KiaKunjunganFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Kunjungan KIA: ANC/PNC/bayi/balita pada satu register ibu.
 */
class KiaKunjungan extends Model
{
    /** @use HasFactory<KiaKunjunganFactory> */
    use HasFactory;

    protected $table = 'kia_kunjungans';

    protected $fillable = [
        'register_id',
        'tanggal',
        'jenis',
        'bb',
        'tb',
        'tensi',
        'djj',
        'keluhan',
        'tindakan',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'register_id' => 'integer',
            'tanggal' => 'date',
            'bb' => 'float',
            'tb' => 'float',
            'djj' => 'integer',
        ];
    }

    protected static function newFactory(): KiaKunjunganFactory
    {
        return KiaKunjunganFactory::new();
    }

    /**
     * @return BelongsTo<KiaRegister, $this>
     */
    public function register(): BelongsTo
    {
        return $this->belongsTo(KiaRegister::class, 'register_id');
    }
}
