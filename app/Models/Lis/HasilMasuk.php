<?php

namespace App\Models\Lis;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu masukan hasil dari vendor LIS yang belum dicocokkan ke master HIS.
 */
class HasilMasuk extends Model
{
    protected $table = 'lis_hasil_masuk_log';

    protected $fillable = [
        'lis_vendor_id',
        'no_sep',
        'no_rm',
        'kode_test_vendor',
        'kode_test_his',
        'nilai_mentah',
        'nilai_tererminologi_kode',
        'berhasil_dipetakan',
        'pesan_petakan',
        'user_input',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'berhasil_dipetakan' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<VendorLis, $this>
     */
    public function vendor(): BelongsTo
    {
        return $this->belongsTo(VendorLis::class, 'lis_vendor_id');
    }
}
