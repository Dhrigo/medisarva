<?php

namespace App\Models\Master\Metadata;

use Illuminate\Database\Eloquent\Model;

class IcdOTopografi extends Model
{
    protected $table = 'master_icd_o_topografis';

    protected $fillable = ['kode', 'deskripsi'];
}
