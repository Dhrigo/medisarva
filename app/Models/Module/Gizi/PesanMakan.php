<?php

namespace App\Models\Module\Gizi;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PesanMakan extends Model
{
    protected $table = 'gizi_pesan_makans';

    protected $fillable = [
        'user_id',
        'nomor_register',
        'pasien',
        'tanggal',
        'menu_id',
        'label',
        'jumlah',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'jumlah' => 'integer',
        ];
    }

    public function menu(): BelongsTo
    {
        return $this->belongsTo(MenuMakan::class, 'menu_id');
    }
}
