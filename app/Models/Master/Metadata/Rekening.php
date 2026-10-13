<?php

namespace App\Models\Master\Metadata;

use Illuminate\Database\Eloquent\Model;

class Rekening extends Model
{
    protected $table = 'master_rekenings';

    protected $fillable = ['kode', 'nama', 'bank'];
}
