<?php

namespace App\Models\Pembayaran;

use App\Enums\StatusPiutang;
use App\Models\Module\Pasien\Pasien;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Piutang extends Model
{
    protected $table = 'pembayaran_piutangs';

    protected $fillable = [
        'nomor',
        'pasien_id',
        'pembayaran_tagihan_id',
        'total',
        'terbayar',
        'status',
        'tanggal',
        'keterangan',
        'buat_oleh',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'total' => 'float',
            'terbayar' => 'float',
            'status' => StatusPiutang::class,
            'tanggal' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Pasien, $this>
     */
    public function pasien(): BelongsTo
    {
        return $this->belongsTo(Pasien::class);
    }

    /**
     * @return BelongsTo<Tagihan, $this>
     */
    public function tagihan(): BelongsTo
    {
        return $this->belongsTo(Tagihan::class, 'pembayaran_tagihan_id');
    }

    /**
     * @return HasMany<PiutangAngsuran, $this>
     */
    public function angsurans(): HasMany
    {
        return $this->hasMany(PiutangAngsuran::class, 'pembayaran_piutang_id');
    }

    public function sisa(): float
    {
        return max(0.0, (float) $this->total - (float) $this->terbayar);
    }
}
