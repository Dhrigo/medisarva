<?php

namespace App\Models\Bpjs;

use Illuminate\Database\Eloquent\Model;

/**
 * Klaim JKN.
 *
 * Empat basis biaya disimpan sebagai angka k respon tiga sumbur yang berbeda,
 * memudahkan penelusuran selisih: setujui lebih kecil dari RS atau pengajuan
 * bila tarif tidak setuju sudah sejak awal diketahui.
 */
class Klaim extends Model
{
    protected $table = 'bpjs_klaims';

    protected $fillable = [
        'no_sep',
        'no_fpk',
        'no_kartu',
        'nama_peserta',
        'no_rm',
        'kelas_rawat',
        'poli',
        'tgl_sep',
        'tgl_pulang',
        'jenis_pelayanan',
        'inacbg_kode',
        'inacbg_nama',
        'biaya_pengajuan',
        'biaya_setujui',
        'biaya_tarif_grouper',
        'biaya_tarif_rs',
        'biaya_topup',
        'status',
        'oleh',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kelas_rawat' => 'integer',
            'biaya_pengajuan' => 'float',
            'biaya_setujui' => 'float',
            'biaya_tarif_grouper' => 'float',
            'biaya_tarif_rs' => 'float',
            'biaya_topup' => 'float',
            'status' => 'integer',
        ];
    }

    /**
     * Selisih antara biaya yang diajukan dan yang disetujui BPJS.
     * Positif berarti RS kekurang setuju, ini yang sering diperdebatkan.
     */
    public function selisihPengajuanSetujui(): float
    {
        return round($this->biaya_setujui - $this->biaya_pengajuan, 2);
    }

    /**
     * Selisih tarif grouper dengan tarif RS (biaya dirawat RS sebenarnya).
     */
    public function selisihGrouperRs(): float
    {
        return round($this->biaya_tarif_rs - $this->biaya_tarif_grouper, 2);
    }

    /**
     * Status label untuk layar.
     */
    public function labelStatus(): string
    {
        return match ($this->status) {
            1 => 'Proses Verifikasi',
            2 => 'Pending Verifikasi',
            3 => 'Klaim',
            default => 'Status '.$this->status,
        };
    }
}
