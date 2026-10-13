<?php

namespace App\Models\Master\Metadata;

use Illuminate\Database\Eloquent\Model;

class Ppk extends Model
{
    protected $table = 'master_ppks';

    protected $fillable = ['kode', 'nama', 'wilayah'];
}
