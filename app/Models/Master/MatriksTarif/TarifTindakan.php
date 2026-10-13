<?php

namespace App\Models\Master\MatriksTarif;

use App\Models\Module\Master\Data\Medis\Tindakan;
use App\Models\Module\Master\Data\Umum\Penjamin;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Tarif satu tindakan untuk satu kombinasi kelas rawat dan penjamin.
 *
 * Kunci unik tindakan + kelas + penjamin membuat penyimpanan idempoten;
 * nomor_sk dan tanggal_sk menjadi dasar kepatuhan harga reguler.
 */
class TarifTindakan extends Model
{
    protected $table = 'master_tarif_tindakans';

    protected $fillable = [
        'tindakan_id',
        'kelas_rawat',
        'penjamin_id',
        'tarif',
        'nomor_sk',
        'tanggal_sk',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tarif' => 'float',
            'kelas_rawat' => 'integer',
            'tanggal_sk' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Tindakan, $this>
     */
    public function tindakan(): BelongsTo
    {
        return $this->belongsTo(Tindakan::class);
    }

    /**
     * @return BelongsTo<Penjamin, $this>
     */
    public function penjamin(): BelongsTo
    {
        return $this->belongsTo(Penjamin::class);
    }
}
