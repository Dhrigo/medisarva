<?php

namespace App\Models\Module\Gizi;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MenuMakan extends Model
{
    protected $table = 'gizi_menu_makans';

    protected $fillable = [
        'nama',
        'hari',
        'jenis',
        'harga',
    ];

    protected function casts(): array
    {
        return [
            'harga' => 'decimal:2',
        ];
    }

    public function pesans(): HasMany
    {
        return $this->hasMany(PesanMakan::class, 'menu_id');
    }
}
