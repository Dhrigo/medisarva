<?php

namespace App\Models\RawatInap;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Tempat tidur adalah entitas tersendiri, bukan kolom di kamar.
 *
 * SIMGOS meniru hal itu karena tempat tidur butuh status (terisi/kosong/perbaikan)
 * dan tarif sendiri. Apps Klinik menegakkan aturan: penugasan tempat tidur
 * mencatat siapa yang menugaskan; tempat tidur tidak dapat ditugaskan dua
 * kali pada saat bersamaan.
 */
class TempatTidur extends Model
{
    protected $table = 'rawat_inap_tempat_tidurs';

    protected $fillable = [
        'rawat_inap_kamar_id',
        'nama_tempat_tidur',
        'status',
        'tarif_harian',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tarif_harian' => 'float',
        ];
    }

    /**
     * @return BelongsTo<Kamar, $this>
     */
    public function kamar(): BelongsTo
    {
        return $this->belongsTo(Kamar::class, 'rawat_inap_kamar_id');
    }
}
