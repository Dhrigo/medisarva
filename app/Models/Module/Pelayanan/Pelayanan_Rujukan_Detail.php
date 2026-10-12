<?php

namespace App\Models\Module\Pelayanan;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pelayanan_Rujukan_Detail extends Model
{
    use HasFactory;

    protected $table = 'pelayanan_rujukan_detail';

    protected $fillable = [
        'pelayanan_rujukan_id',
        'jenis_rujukan',
        'tujuan_rujukan',
        'opsi_rujukan',
        'sarana',
        'kategori_rujukan',
        'alasanTacc',
        'spesialis',
        'sub_spesialis',
        'tujuan_rujukan_spesialis',
        'igd_rujukan_khusus',
        'subspesialis_khusus',
        'tanggal_rujukan_khusus',
        'tujuan_rujukan_khusus',
        // Informasi Faskes Tujuan
        'nama_faskes',
        'alamat_faskes',
        'telepon_faskes',
        'kelas',
        'kecamatan',
        'jarak',
        'jam_buka',
        'kapasitas',
        'jumlah_rujukan',
        'persentase_kapasitas',
        // Data BPJS
        'rujukan_lanjut',
        'kode_sip',
        'response_bpjs',
    ];

    protected $casts = [
        'tanggal_rujukan_khusus' => 'date',
        'rujukan_lanjut' => 'array',
        'response_bpjs' => 'array',
    ];

    /**
     * Relationship: Detail belongs to Pelayanan Rujukan
     */
    public function pelayananRujukan(): BelongsTo
    {
        return $this->belongsTo(Pelayanan_Rujukan::class, 'pelayanan_rujukan_id');
    }
}
