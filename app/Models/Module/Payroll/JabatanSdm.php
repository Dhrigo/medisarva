<?php

namespace App\Models\Module\Payroll;

use Illuminate\Database\Eloquent\Model;

/**
 * Daftar jabatan pegawai yang menentukan besaran gaji.
 */
class JabatanSdm extends Model
{
    protected $table = 'jabatan_sdms';

    /** @var list<string> */
    protected $fillable = [
        'nama',
    ];
}
