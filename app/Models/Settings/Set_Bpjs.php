<?php

namespace App\Models\Settings;

use Illuminate\Database\Eloquent\Model;

class Set_Bpjs extends Model
{
    protected $table = 'set_bpjs';

    protected $fillable = [
        'KPFK',
        'CONSID',
        'USERNAME',
        'PASSWORD',
        'SECRET_KEY',
        'USER_KEY',
        'kedeputian_wilayah',
        'kantor_cabang',
        'user_mjkn',
        'password_mjkn',
    ];

    protected $hidden = [
        'PASSWORD',
        'SECRET_KEY',
        'USER_KEY',
        'password_mjkn',
    ];
}
