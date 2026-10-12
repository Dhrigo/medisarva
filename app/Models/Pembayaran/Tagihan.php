<?php

namespace App\Models\Pembayaran;

use App\Models\Module\Pemdaftaran\Pendaftaran;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Tagihan pasien.
 *
 * Satu tagihan boleh menaungi beberapa pendaftaran, mengikuti SIMGOS.
 * Setelah `terkunci`, rincian tidak boleh berubah.
 */
class Tagihan extends Model
{
    protected $table = 'pembayaran_tagihans';

    protected $fillable = [
        'nomor',
        'tanggal',
        'jenis',
        'pembulatan',
        'total',
        'terkunci',
        'dikunci_oleh',
        'dikunci_pada',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal' => 'datetime',
            'jenis' => 'integer',
            'pembulatan' => 'float',
            'total' => 'float',
            'terkunci' => 'boolean',
            'dikunci_pada' => 'datetime',
        ];
    }

    /**
     * @return BelongsToMany<Pendaftaran, $this>
     */
    public function pendaftarans(): BelongsToMany
    {
        return $this->belongsToMany(
            Pendaftaran::class,
            'pembayaran_tagihan_pendaftarans',
            'pembayaran_tagihan_id',
            'pendaftaran_id',
        );
    }

    /**
     * @return HasMany<TagihanKomponen, $this>
     */
    public function komponens(): HasMany
    {
        return $this->hasMany(TagihanKomponen::class, 'pembayaran_tagihan_id');
    }
}
