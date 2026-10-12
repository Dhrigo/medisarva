<?php

namespace App\Models\Apotek;

use App\Services\Apotek\ItemResep;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu baris resep.
 *
 * Model ini dapat dikonversi menjadi {@see ItemResep} supaya aturan
 * keselamatan bekerja pada nilai yang sudah dibersihkan, bukan pada baris
 * database apa adanya.
 */
class ResepItem extends Model
{
    protected $table = 'apotek_resep_items';

    protected $fillable = [
        'apotek_resep_id',
        'kode_barang',
        'nama_barang',
        'qty',
        'satuan',
        'ruang_id',
        'asal_resep',
        'sisa_layanan_qty',
        'instruksi',
        'signa',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'qty' => 'float',
            'sisa_layanan_qty' => 'float',
            'ruang_id' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Resep, $this>
     */
    public function resep(): BelongsTo
    {
        return $this->belongsTo(Resep::class, 'apotek_resep_id');
    }

    public function keItemResep(): ItemResep
    {
        return new ItemResep(
            id: (int) $this->id,
            nama: (string) $this->nama_barang,
            kodeBarang: (string) $this->kode_barang,
            ruangId: (int) ($this->ruang_id ?? 0),
            qty: (float) $this->qty,
            satuan: (string) ($this->satuan ?? ''),
            asalResep: $this->asal_resep,
            sisaLayanan: $this->sisa_layanan_qty === null ? null : (float) $this->sisa_layanan_qty,
        );
    }
}
