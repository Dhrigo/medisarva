<?php

namespace App\Models\Master\Metadata;

use Illuminate\Database\Eloquent\Model;

class TempatLahir extends Model
{
    protected $table = 'master_tempat_lahirs';

    protected $fillable = ['nama'];
}
