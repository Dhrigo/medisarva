<?php

namespace App\Models\Inacbg;

use App\Models\Module\Pemdaftaran\Pendaftaran;
use App\Models\Pembayaran\Tagihan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Hasil grouping satu tagihan INA-CBG.
 */
class Grouping extends Model
{
    protected $table = 'inacbg_groupings';

    protected $fillable = [
        'pendaftaran_id',
        'pembayaran_tagihan_id',
        'inacbg',
        'regional',
        'kelas_rawat',
        'kelas_hak',
        'jenis_pelayanan',
        'tarif_inacbg',
        'tarif_hak',
        'total_tagihan',
        'sisa_pasien',
        'topup',
        'komponen',
        'status',
        'grouping_oleh',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kelas_rawat' => 'integer',
            'kelas_hak' => 'integer',
            'jenis_pelayanan' => 'integer',
            'tarif_inacbg' => 'float',
            'tarif_hak' => 'float',
            'total_tagihan' => 'float',
            'sisa_pasien' => 'float',
            'topup' => 'float',
            'komponen' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Pendaftaran, $this>
     */
    public function pendaftaran(): BelongsTo
    {
        return $this->belongsTo(Pendaftaran::class);
    }

    /**
     * @return BelongsTo<Tagihan, $this>
     */
    public function tagihan(): BelongsTo
    {
        return $this->belongsTo(Tagihan::class, 'pembayaran_tagihan_id');
    }
}
