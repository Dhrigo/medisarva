<?php

namespace App\Models\Module\Aset;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Hasil opname fisik satu aset: keberadaan, kondisi, dan pencatatnya.
 */
class AsetOpname extends Model
{
    protected $table = 'akun_aset_opnames';

    /** @var list<string> */
    protected $fillable = [
        'aset_id',
        'tanggal',
        'fisik_ada',
        'kondisi',
        'petugas',
        'catatan',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'fisik_ada' => 'boolean',
        ];
    }

    public function aset(): BelongsTo
    {
        return $this->belongsTo(Aset::class, 'aset_id');
    }
}
