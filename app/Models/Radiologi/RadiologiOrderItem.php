<?php

namespace App\Models\Radiologi;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu baris pemeriksaan radiologi dalam satu order.
 */
class RadiologiOrderItem extends Model
{
    protected $table = 'radiologi_order_items';

    protected $fillable = [
        'radiologi_order_id',
        'pemeriksaan_id',
        'jenis_id',
        'nama_pemeriksaan',
        'ruang_id',
    ];

    /**
     * @return BelongsTo<RadiologiOrder, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(RadiologiOrder::class, 'radiologi_order_id');
    }
}
