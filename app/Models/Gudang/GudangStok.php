<?php

namespace App\Models\Gudang;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Stok barang pada satu ruang dan satu batch.
 */
class GudangStok extends Model
{
    protected $table = 'gudang_stoks';

    protected $fillable = [
        'gudang_barang_id',
        'ruang',
        'batch',
        'masa_berlaku',
        'stok',
        'terverifikasi_oleh',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'masa_berlaku' => 'date',
            'stok' => 'float',
            'terverifikasi_oleh' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<GudangBarang, $this>
     */
    public function barang(): BelongsTo
    {
        return $this->belongsTo(GudangBarang::class, 'gudang_barang_id');
    }

    /**
     * @return HasMany<MutasiStok, $this>
     */
    public function mutasi(): HasMany
    {
        return $this->hasMany(MutasiStok::class, 'gudang_stok_id');
    }
}
