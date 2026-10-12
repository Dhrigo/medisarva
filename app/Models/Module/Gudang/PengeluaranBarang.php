<?php

namespace App\Models\Module\Gudang;

use App\Models\Module\Master\Data\Gudang\Supplier;
use App\Traits\HasUserInput;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PengeluaranBarang extends Model
{
    use HasFactory, HasUserInput;

    protected $table = 'pengeluaran_barang';

    protected $fillable = [
        'user_input',
        'jenis_pengeluaran',
        'supplier_id',
        'keterangan',
        'tanggal_return',
        'kode_barang_keluar',
        'nama_pemeriksa',
        'nama_approver',
        'pembelian_id',
    ];

    public function items()
    {
        return $this->hasMany(PengeluaranBarangItem::class, 'pengeluaran_id');
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }
}
