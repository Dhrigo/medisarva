<?php

namespace App\Models\Bpjs;

use Database\Factories\Bpjs\SepFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * SEP BPJS.
 *
 * Satu baris untuk satu nomor SEP. Penghapusan bersifat lunak lewat kolom
 * status ('hapus'), bukan penghapusan baris, agar jejak nomor SEP utuh.
 */
class Sep extends Model
{
    /** @use HasFactory<SepFactory> */
    use HasFactory;

    protected $table = 'bpjs_seps';

    protected $fillable = [
        'no_sep',
        'no_kartu',
        'no_rm',
        'nama_pasien',
        'tanggal_sep',
        'jenis_pelayanan',
        'kelas_rawat',
        'kode_diagnosa',
        'kode_poli',
        'kode_dokter',
        'status',
        'status_bridging',
        'catatan',
        'dibuat_oleh',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_sep' => 'date',
        ];
    }
}
