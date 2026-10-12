<?php

namespace App\Models\Module\Gudang;

use App\Traits\HasUserInput;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Permintaan_Barang_Detail extends Model
{
    use HasFactory, HasUserInput;

    protected $table = 'permintaan_barang_details';

    protected $fillable = [
        'user_input',
        'kode_request',
        'kode_obat_alkes',
        'nama_obat_alkes',
        'qty',
        'jenis_barang',
    ];

    public function permintaanBarang()
    {
        return $this->belongsTo(Permintaan_Barang::class, 'kode_request', 'kode_request');
    }
}
