<?php

namespace App\Models\Module\Akuntansi;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Baris jurnal umum: satu sisi debit/kredit terhadap sebuah COA.
 */
class JurnalUmumDetail extends Model
{
    protected $table = 'jurnal_umum_details';

    protected $fillable = [
        'jurnal_id',
        'coa_id',
        'debit',
        'kredit',
    ];

    protected function casts(): array
    {
        return [
            'debit' => 'decimal:2',
            'kredit' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<Coa, self>
     */
    public function coa(): BelongsTo
    {
        return $this->belongsTo(Coa::class, 'coa_id');
    }
}
