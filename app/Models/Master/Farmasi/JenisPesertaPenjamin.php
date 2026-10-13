<?php

namespace App\Models\Master\Farmasi;

use App\Models\Module\Master\Data\Umum\Penjamin;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Jenis peserta yang diterima sebuah penjamin (DiriSendiri, Keluarga, PBI).
 *
 * Kombinasi penjamin + jenis diegaskan unik karena SK penetapan jenis
 * peserta menyebut penjamin dan jenis secara eksklusif.
 */
class JenisPesertaPenjamin extends Model
{
    protected $table = 'master_jenis_peserta_penjamins';

    protected $fillable = ['penjamin_id', 'jenis', 'nomor_sk', 'tanggal_sk'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_sk' => 'date',
        ];
    }

    /**
     * Penjamin pemilik jenis peserta ini.
     */
    public function penjamin(): BelongsTo
    {
        return $this->belongsTo(Penjamin::class, 'penjamin_id');
    }
}
