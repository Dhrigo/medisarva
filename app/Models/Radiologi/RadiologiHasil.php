<?php

namespace App\Models\Radiologi;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Bacaan radiolog untuk satu order atau satu item.
 *
 * Hasil radiologi bersifat teks bebas: temuan dan kesan ditulis radiolog, dan
 * penanda abnormal adalah penilaian manusia, bukan hitungan sistem seperti
 * pada laboratorium. Karena itu nilai pada model ini tidak boleh mengklaim
 * sebagai hasil kalkulasi.
 */
class RadiologiHasil extends Model
{
    protected $table = 'radiologi_hasils';

    protected $fillable = [
        'radiologi_order_id',
        'radiologi_order_item_id',
        'temuan',
        'kesan',
        'abnormal',
        'study_instance_uid',
        'dibaca_oleh',
        'dibaca_pada',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'abnormal' => 'boolean',
            'dibaca_pada' => 'datetime',
            'dibaca_oleh' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<RadiologiOrder, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(RadiologiOrder::class, 'radiologi_order_id');
    }

    /**
     * @return BelongsTo<RadiologiOrderItem, $this>
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(RadiologiOrderItem::class, 'radiologi_order_item_id');
    }

    /**
     * Hasil tanpa tulisan apa pun belum layak dipakai sebagai bacaan.
     */
    public function kosong(): bool
    {
        return blank($this->temuan) && blank($this->kesan);
    }
}
