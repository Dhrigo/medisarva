<?php

namespace App\Models\Master\Metadata;

use Illuminate\Database\Eloquent\Model;

class IcdOMorfologi extends Model
{
    protected $table = 'master_icd_o_morfologis';

    protected $fillable = ['kode', 'deskripsi'];
}
