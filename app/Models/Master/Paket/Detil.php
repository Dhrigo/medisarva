<?php

namespace App\Models\Master\Paket;

use App\Models\Module\Master\Data\Medis\Tindakan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Baris komponen paket: dapat merujuk master tindakan atau label bebas
 * untuk komponen non-tindakan (farmasi, akomodasi, alat, dll).
 */
class Detil extends Model
{
    protected $table = 'master_paket_detils';

    protected $fillable = [
        'paket_id',
        'jenis',
        'tindakan_id',
        'label',
        'qty',
        'harga',
        'nomor_sk',
        'tanggal_sk',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'qty' => 'integer',
            'harga' => 'float',
            'tanggal_sk' => 'date',
        ];
    }

    /**
     * Master tindakan sumber tarif, bila jenis paket komponen tindakan.
     *
     * @return BelongsTo<Tindakan, $this>
     */
    public function tindakan(): BelongsTo
    {
        return $this->belongsTo(Tindakan::class, 'tindakan_id');
    }
}
