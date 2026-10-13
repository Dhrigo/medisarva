<?php

namespace App\Models\Master\Farmasi;

use App\Models\Module\Master\Data\Umum\Penjamin;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use RuntimeException;

/**
 * Margin farmasi yang disepakati tiap penjamin.
 *
 * Satu penjamin memakai satu margin (kunci unik penjamin_id). Margin berupa
 * persentase dengan batas wajar 0-100; nilai di luar batas ditolak di level
 * model agar tidak tersimpan walau sumber datanya melewati validasi lapisan
 * HTTP.
 */
class MarginPenjaminFarmasi extends Model
{
    protected $table = 'master_margin_penjamin_farmasis';

    protected $fillable = ['penjamin_id', 'margin_percent', 'nomor_sk', 'tanggal_sk'];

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
     * Tolak margin di luar rentang wajar 0-100 persen.
     */
    public function setMarginPercentAttribute(mixed $value): void
    {
        $persen = (float) $value;

        if ($persen < 0 || $persen > 100) {
            throw new RuntimeException("margin_percent harus di rentang 0-100, dapat {$persen}.");
        }

        $this->attributes['margin_percent'] = $persen;
    }

    /**
     * Penjamin pemilik margin ini.
     */
    public function penjamin(): BelongsTo
    {
        return $this->belongsTo(Penjamin::class, 'penjamin_id');
    }
}
