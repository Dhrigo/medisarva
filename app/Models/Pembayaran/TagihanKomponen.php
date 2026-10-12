<?php

namespace App\Models\Pembayaran;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu kategori biaya pada tagihan.
 *
 * Menggantikan 18 kolom besar SIMGOS agar kategori baru tidak jatuh ke
 * KEPERAWATAN sebagai sisa.
 */
class TagihanKomponen extends Model
{
    protected $table = 'pembayaran_tagihan_komponens';

    protected $fillable = [
        'pembayaran_tagihan_id',
        'kategori',
        'total',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'total' => 'float',
        ];
    }

    /**
     * @return BelongsTo<Tagihan, $this>
     */
    public function tagihan(): BelongsTo
    {
        return $this->belongsTo(Tagihan::class, 'pembayaran_tagihan_id');
    }
}
