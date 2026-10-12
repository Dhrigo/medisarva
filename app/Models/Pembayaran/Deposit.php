<?php

namespace App\Models\Pembayaran;

use App\Models\Module\Pasien\Pasien;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Deposit extends Model
{
    protected $table = 'pembayaran_deposits';

    protected $fillable = [
        'nomor',
        'pasien_id',
        'jenis',
        'nominal',
        'saldo',
        'tanggal',
        'referensi',
        'petugas',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jenis' => 'string',
            'nominal' => 'float',
            'saldo' => 'float',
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
}
