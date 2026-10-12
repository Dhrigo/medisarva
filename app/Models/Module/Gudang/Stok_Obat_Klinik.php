<?php

namespace App\Models\Module\Gudang;

use App\Models\Module\Master\Data\Gudang\Daftar_Barang;
use App\Traits\HasUserInput;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Stok_Obat_Klinik extends Model
{
    use HasFactory, HasUserInput;

    protected $table = 'stok_obat_klinik';

    protected $fillable = [
        'user_input',
        'kode_obat_alkes',
        'nama_obat_alkes',
        'qty',
        'tanggal_terima_obat',
        'expired',
        'nomor_seri',
    ];

    /**
     * Relasi ke Daftar Barang
     * stok_obat_klinik.kode_obat_alkes = daftar_barang.kode
     */
    public function daftarBarang()
    {
        return $this->belongsTo(Daftar_Barang::class, 'kode_obat_alkes', 'kode');
    }
}
