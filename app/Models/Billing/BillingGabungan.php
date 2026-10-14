<?php

namespace App\Models\Billing;

use Database\Factories\Billing\BillingGabunganFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Hasil gabungan billing rawat inap satu periode perawatan.
 */
class BillingGabungan extends Model
{
    /** @use HasFactory<BillingGabunganFactory> */
    use HasFactory;

    protected $table = 'billing_gabungans';

    protected $fillable = [
        'pendaftaran_id',
        'pasien_id',
        'tanggal_masuk',
        'tanggal_keluar',
        'nama_ruang',
        'kelas',
        'total_akomodasi',
        'total_visite',
        'total_tindakan',
        'total_obat',
        'total',
        'status',
        'tagihan_id',
        'dibuat_oleh',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_masuk' => 'date',
            'tanggal_keluar' => 'date',
            'total_akomodasi' => 'decimal:2',
            'total_visite' => 'decimal:2',
            'total_tindakan' => 'decimal:2',
            'total_obat' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    protected static function newFactory(): BillingGabunganFactory
    {
        return BillingGabunganFactory::new();
    }
}
