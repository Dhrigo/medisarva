<?php

namespace App\Models\Gudang;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu mutasi stok.
 *
 * Ledger immutable. `stok_sesudah` adalah cache, sumber kebenaran mutlak tetap
 * tersimpan; korekasi dilakukan mutasi baru yang merujuk pada terdahulu.
 */
class MutasiStok extends Model
{
    protected $table = 'gudang_mutasi_stoks';

    protected $fillable = [
        'gudang_stok_id',
        'gudang_barang_id',
        'tipe',
        'qty',
        'qty_sebelum',
        'qty_sesudah',
        'referensi_tipe',
        'referensi_id',
        'catatan',
        'user_input',
        'dibalik_oleh',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'qty' => 'float',
            'qty_sebelum' => 'float',
            'qty_sesudah' => 'float',
            'dibalik_oleh' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<GudangStok, $this>
     */
    public function stok(): BelongsTo
    {
        return $this->belongsTo(GudangStok::class, 'gudang_stok_id');
    }
}
