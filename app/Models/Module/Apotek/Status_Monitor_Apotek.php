<?php

namespace App\Models\Module\Apotek;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Status_Monitor_Apotek extends Model
{
    use HasFactory;

    protected $table = 'status_monitor_apoteks';

    protected $fillable = [
        'no_rawat',
        'signature',
        'statements',
    ];

    protected $casts = [
        'statements' => 'array',
    ];
}
