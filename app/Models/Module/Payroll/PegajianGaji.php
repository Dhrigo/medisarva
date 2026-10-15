<?php

namespace App\Models\Module\Payroll;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pegajian gaji satu pegawai untuk satu periode.
 *
 * `nomor` (format PGJ-{periode}-{pegawai}) menjadi kunci idempoten: penyajian
 * gaji yang sama dipakai ulang, bukan digandakan. `jumlah_final` adalah gaji
 * bersih setelah tunjangan ditambah dan potongan dikenakan, tidak pernah di
 * bawah nol.
 */
class PegajianGaji extends Model
{
    protected $table = 'pegajian_gajis';

    /** @var list<string> */
    protected $appends = ['jumlah_final', 'jumlah_bersih'];

    /** @var list<string> */
    protected $fillable = [
        'nomor',
        'user_id',
        'periode_id',
        'jabatan_id',
        'jumlah',
        'potongan',
        'tunjangan',
        'status_ptkp',
        'npwp',
        'iuran_pensiun',
        'bruto',
        'pph21',
        'metode_pph',
        'catatan',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jumlah' => 'float',
            'potongan' => 'float',
            'tunjangan' => 'float',
            'npwp' => 'boolean',
            'iuran_pensiun' => 'float',
            'bruto' => 'float',
            'pph21' => 'float',
        ];
    }

    /**
     * Gaji akhir = jumlah + tunjangan - potongan, minimal nol.
     */
    public function getJumlahFinalAttribute(): float
    {
        return max(0.0, $this->jumlah + $this->tunjangan - $this->potongan);
    }

    /**
     * Gaji bersih = gaji akhir - PPh 21, minimal nol.
     */
    public function getJumlahBersihAttribute(): float
    {
        return max(0.0, $this->jumlah_final - $this->pph21);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function periode(): BelongsTo
    {
        return $this->belongsTo(Periode::class, 'periode_id');
    }

    public function jabatan(): BelongsTo
    {
        return $this->belongsTo(JabatanSdm::class, 'jabatan_id');
    }
}
