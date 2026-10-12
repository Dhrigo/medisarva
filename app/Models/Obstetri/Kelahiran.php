<?php

namespace App\Models\Obstetri;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu bayi yang lahir.
 */
class Kelahiran extends Model
{
    protected $table = 'kelahirans';

    protected $fillable = [
        'persalinan_id',
        'nama_bayi',
        'jenis_kelamin',
        'panjang_cm',
        'berat_gram',
        'astat_bayi',
        'nama_ayah',
        'nama_ibu',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jenis_kelamin' => 'string',
            'panjang_cm' => 'integer',
            'berat_gram' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Persalinan, $this>
     */
    public function persalinan(): BelongsTo
    {
        return $this->belongsTo(Persalinan::class, 'persalinan_id');
    }

    public function bayiJaninBersama(): bool
    {
        return $this->berat_gram >= 500;
    }
}
