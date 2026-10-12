<?php

namespace App\Models\Sdm;

use App\Models\Module\SDM\Dokter;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Lisensi tenaga medis: STR, SIP, SP, SIK.
 *
 * SIMGOS menyimpannya di `general/doktersmf` tanpa menegakkan masa berlaku.
 * Apps Klinik menyimpan tanggal berlaku dan memeriksa STR aktif sebelum
 * kunjungan dilayani.
 */
class Lisensi extends Model
{
    protected $table = 'sdm_lisensis';

    protected $fillable = [
        'dokter_id',
        'jenis',
        'nomor',
        'penerbit',
        'mulai',
        'berakhir',
        'catatan',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'mulai' => 'date',
            'berakhir' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Dokter, $this>
     */
    public function dokter(): BelongsTo
    {
        return $this->belongsTo(Dokter::class);
    }

    /**
     * STR aktif berarti nomor terdaftar dan masa berlakunya belum lewat.
     */
    public function aktif(): bool
    {
        $hariIni = now()->startOfDay();

        if ($this->mulai !== null && $this->mulai->greaterThan($hariIni)) {
            return false;
        }

        return $this->berakhir === null || $this->berakhir->endOfDay()->greaterThanOrEqualTo($hariIni);
    }
}
