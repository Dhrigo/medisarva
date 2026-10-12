<?php

namespace App\Models\Pembayaran;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PiutangAngsuran extends Model
{
    protected $table = 'pembayaran_piutang_angsurans';

    protected $fillable = [
        'pembayaran_piutang_id',
        'urutan',
        'nominal',
        'tanggal',
        'petugas',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'urutan' => 'integer',
            'nominal' => 'float',
            'tanggal' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Piutang, $this>
     */
    public function piutang(): BelongsTo
    {
        return $this->belongsTo(Piutang::class, 'pembayaran_piutang_id');
    }
}
