<?php

namespace App\Models\Pembayaran;

use App\Enums\JenisDiskon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Diskon extends Model
{
    protected $table = 'pembayaran_diskons';

    protected $fillable = [
        'pembayaran_tagihan_id',
        'jenis',
        'dokter_id',
        'total',
        'alasan',
        'petugas',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jenis' => JenisDiskon::class,
            'total' => 'float',
        ];
    }

    /**
     * @return BelongsTo<Tagihan, $this>
     */
    public function tagihan(): BelongsTo
    {
        return $this->belongsTo(Tagihan::class, 'pembayaran_tagihan_id');
    }
}
