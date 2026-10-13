<?php

namespace App\Models\Master\MatriksTarif;

use App\Models\Module\Master\Data\Umum\Penjamin;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Margin penjualan obat per kelas layanan penjamin.
 *
 * Satu penjamin satu margin; nomor_sk dan tanggal_sk menjadi dasar kepatuhan
 * harga reguler.
 */
class TarifFarmasiKelas extends Model
{
    protected $table = 'master_tarif_farmasi_kelass';

    protected $fillable = [
        'penjamin_id',
        'margin_percent',
        'nomor_sk',
        'tanggal_sk',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'margin_percent' => 'float',
            'tanggal_sk' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Penjamin, $this>
     */
    public function penjamin(): BelongsTo
    {
        return $this->belongsTo(Penjamin::class);
    }
}
