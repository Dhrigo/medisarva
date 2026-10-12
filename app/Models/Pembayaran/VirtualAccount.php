<?php

namespace App\Models\Pembayaran;

use App\Enums\StatusVirtualAccount;
use App\Models\Module\Pasien\Pasien;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VirtualAccount extends Model
{
    protected $table = 'pembayaran_virtual_accounts';

    protected $fillable = [
        'nomor',
        'pembayaran_tagihan_id',
        'pasien_id',
        'akun',
        'sub_akun',
        'nominal',
        'bank',
        'status',
        'berakhir_pada',
        'dibayar_pada',
        'dibayar_nominal',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => StatusVirtualAccount::class,
            'nominal' => 'float',
            'dibayar_nominal' => 'float',
            'berakhir_pada' => 'datetime',
            'dibayar_pada' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Tagihan, $this>
     */
    public function tagihan(): BelongsTo
    {
        return $this->belongsTo(Tagihan::class, 'pembayaran_tagihan_id');
    }

    /**
     * @return BelongsTo<Pasien, $this>
     */
    public function pasien(): BelongsTo
    {
        return $this->belongsTo(Pasien::class);
    }
}
