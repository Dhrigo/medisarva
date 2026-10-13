<?php

namespace App\Models\Module\Aset;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AsetPindah extends Model
{
    protected $table = 'akun_aset_pindahs';

    protected $fillable = [
        'aset_id',
        'lokasi_baru',
        'tanggal',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
        ];
    }

    public function aset(): BelongsTo
    {
        return $this->belongsTo(Aset::class, 'aset_id');
    }
}
