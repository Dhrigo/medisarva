<?php

namespace App\Models\Module\Kasir;

use App\Traits\HasUserInput;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Kasir extends Model
{
    use HasFactory, HasUserInput;

    protected $table = 'kasirs';

    protected $fillable = [
        'user_input',
        'kode_faktur',
        'no_rawat',
        'no_rm',
        'nama',
        'sex',
        'usia',
        'alamat',
        'poli',
        'dokter',
        'jenis_perawatan',
        'penjamin',
        'tanggal',
        'sub_total',
        'potongan_harga',
        'administrasi',
        'materai',
        'total',
        'tagihan',
        'kembalian',
        'payment_method_1',
        'payment_nominal_1',
        'payment_type_1',
        'payment_ref_1',
        'payment_method_2',
        'payment_nominal_2',
        'payment_type_2',
        'payment_ref_2',
        'payment_method_3',
        'payment_nominal_3',
        'payment_type_3',
        'payment_ref_3',
    ];

    public function details()
    {
        return $this->hasMany(Kasir_Detail::class, 'kode_faktur', 'kode_faktur');
    }

    public function apotek_lunas()
    {
        return $this->hasMany(Kasir_Detail::class, 'kode_faktur', 'kode_faktur')
            ->whereNotNull('nama_obat_tindakan')
            ->select([
                'id',
                'kode_faktur',
                'no_rawat',
                'no_rm',
                'nama_obat_tindakan',
                'harga_obat_tindakan',
                'qty',
                'total as total_sementara',
                'tanggal',
            ]);
    }
}
