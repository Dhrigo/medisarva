<?php

namespace App\Models\Depo;

use Database\Factories\Depo\DepoStokFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu baris stok milik satu depo.
 */
class DepoStok extends Model
{
    /** @use HasFactory<DepoStokFactory> */
    use HasFactory;

    protected $table = 'depo_stoks';

    protected $fillable = [
        'depo_id',
        'kode_barang',
        'nama_barang',
        'satuan',
        'qty',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'qty' => 'float',
        ];
    }

    /**
     * @return BelongsTo<DepoFarmasi, $this>
     */
    public function depo(): BelongsTo
    {
        return $this->belongsTo(DepoFarmasi::class, 'depo_id');
    }
}
