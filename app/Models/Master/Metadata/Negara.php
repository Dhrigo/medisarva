<?php

namespace App\Models\Master\Metadata;

use Illuminate\Database\Eloquent\Model;

class Negara extends Model
{
    protected $table = 'master_negaras';

    protected $fillable = ['kode', 'nama'];
}
