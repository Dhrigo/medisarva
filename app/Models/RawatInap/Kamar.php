<?php

namespace App\Models\RawatInap;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Kamar dalam satu ruangan.
 */
class Kamar extends Model
{
    protected $table = 'rawat_inap_kamars';

    protected $fillable = [
        'rawat_inap_ruangan_id',
        'nama_kamar',
        'kelas',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kelas' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Ruangan, $this>
     */
    public function ruangan(): BelongsTo
    {
        return $this->belongsTo(Ruangan::class, 'rawat_inap_ruangan_id');
    }

    /**
     * @return HasMany<TempatTidur, $this>
     */
    public function tempatTidurs(): HasMany
    {
        return $this->hasMany(TempatTidur::class, 'rawat_inap_kamar_id');
    }
}
