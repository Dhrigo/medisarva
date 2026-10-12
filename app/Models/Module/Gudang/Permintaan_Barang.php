<?php

namespace App\Models\Module\Gudang;

use App\Traits\HasUserInput;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Permintaan_Barang extends Model
{
    use HasFactory, HasUserInput;

    protected $table = 'permintaan_barangs';

    protected $fillable = [
        'user_input',
        'kode_request',
        'kode_klinik',
        'nama_klinik',
        'status',
        'tanggal_input',
    ];

    public function details()
    {
        return $this->hasMany(Permintaan_Barang_Detail::class, 'kode_request', 'kode_request');
    }
}
