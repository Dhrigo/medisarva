<?php

namespace App\Models\Module\Payroll;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Periode penggajian bulanan.
 *
 * `harga_lock` menandai periode yang sudah ditutup sehingga data gajinya
 * tidak boleh diubah kembali.
 */
class Periode extends Model
{
    protected $table = 'payroll_periodes';

    /** @var list<string> */
    protected $fillable = [
        'periode',
        'harga_lock',
        'catatan',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'periode' => 'date',
            'harga_lock' => 'boolean',
        ];
    }

    public function gajis(): HasMany
    {
        return $this->hasMany(PegajianGaji::class, 'periode_id');
    }
}
