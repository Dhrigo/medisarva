<?php

namespace App\Models\Module\Akuntansi;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Jurnal umum: kepala jurnal beserta total debit/kredit dan status posting.
 */
class JurnalUmum extends Model
{
    protected $table = 'jurnal_umums';

    protected $fillable = [
        'nomor',
        'tanggal',
        'keterangan',
        'total_debit',
        'total_kredit',
        'seimbang',
        'diposting',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'total_debit' => 'decimal:2',
            'total_kredit' => 'decimal:2',
            'seimbang' => 'boolean',
            'diposting' => 'boolean',
        ];
    }

    /**
     * @return HasMany<JurnalUmumDetail>
     */
    public function details(): HasMany
    {
        return $this->hasMany(JurnalUmumDetail::class, 'jurnal_id');
    }
}
