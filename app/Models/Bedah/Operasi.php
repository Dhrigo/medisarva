<?php

namespace App\Models\Bedah;

use App\Enums\Bedah\StatusOperasi;
use App\Models\Module\Pasien\Pasien;
use App\Models\Module\Pemdaftaran\Pendaftaran;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu operasi beserta tim bedah dan durasi dihitung server.
 */
class Operasi extends Model
{
    protected $table = 'operasis';

    protected $fillable = [
        'pendaftaran_id',
        'pasien_id',
        'operator',
        'asisten_operator',
        'operator_anastesi',
        'jenis_operasi',
        'golongan_operasi',
        'nama_operasi',
        'tanggal_mulai',
        'tanggal_selesai',
        'durasi_menit',
        'pre_bedah',
        'pasca_bedah',
        'laporan_operasi',
        'alasan_pembatalan',
        'komplikasi',
        'menggunakan_implan',
        'jenis_implan',
        'nama_implan',
        'no_seri_implan',
        'perdarahan',
        'status',
        'dibuat_oleh',
        'diverifikasi_oleh',
        'diverifikasi_pada',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => StatusOperasi::class,
            'tanggal_mulai' => 'datetime',
            'tanggal_selesai' => 'datetime',
            'durasi_menit' => 'integer',
            'menggunakan_implan' => 'boolean',
            'perdarahan' => 'integer',
            'diverifikasi_pada' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Pendaftaran, $this>
     */
    public function pendaftaran(): BelongsTo
    {
        return $this->belongsTo(Pendaftaran::class, 'pendaftaran_id');
    }

    /**
     * @return BelongsTo<Pasien, $this>
     */
    public function pasien(): BelongsTo
    {
        return $this->belongsTo(Pasien::class, 'pasien_id');
    }
}
