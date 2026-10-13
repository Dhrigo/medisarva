<?php

namespace App\Models\Master\GroupLab;

use Illuminate\Database\Eloquent\Model;

class GroupPemeriksaan extends Model
{
    protected $table = 'master_group_pemeriksaans';

    protected $fillable = ['nama', 'bidang'];
}
