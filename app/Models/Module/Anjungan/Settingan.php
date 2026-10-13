<?php

namespace App\Models\Module\Anjungan;

use Illuminate\Database\Eloquent\Model;

/**
 * Pengaturan kiosk anjungan dalam pasangan kunci-nilai (aktif 'layar' dsb.).
 */
class Settingan extends Model
{
    protected $table = 'anjungan_settingan_kv';

    protected $fillable = [
        'kunci',
        'nilai',
    ];
}
