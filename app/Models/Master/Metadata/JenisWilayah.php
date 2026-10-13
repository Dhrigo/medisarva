<?php

namespace App\Models\Master\Metadata;

use Illuminate\Database\Eloquent\Model;

class JenisWilayah extends Model
{
    protected $table = 'master_jenis_wilayahs';

    protected $fillable = ['nama'];
}
