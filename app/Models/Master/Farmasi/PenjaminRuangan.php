<?php

namespace App\Models\Master\Farmasi;

use App\Models\Module\Master\Data\Umum\Penjamin;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Ruangan yang dirawatkan sebuah penjamin beserta kelas rawatnya.
 *
 * Kombinasi penjamin + ruangan + kelas diegaskan unik karena penetapan
 * per bedakan kelas biasa disertai SK berbeda.
 */
class PenjaminRuangan extends Model
{
    protected $table = 'master_penjamin_ruangans';

    protected $fillable = ['penjamin_id', 'ruangan', 'kelas_rawat', 'nomor_sk', 'tanggal_sk'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kelas_rawat' => 'integer',
            'tanggal_sk' => 'date',
        ];
    }

    /**
     * Penjamin pemilik ruangan ini.
     */
    public function penjamin(): BelongsTo
    {
        return $this->belongsTo(Penjamin::class, 'penjamin_id');
    }
}
