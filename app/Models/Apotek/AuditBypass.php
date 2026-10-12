<?php

namespace App\Models\Apotek;

use App\Enums\Apotek\PelanggaranKeselamatan;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Jejak audit bypass aturan keselamatan obat.
 *
 * Setiap baris berarti seorang petugas memutuskan melewati aturan untuk satu
 * barang pada satu episode. Baris ini tidak boleh diubah atau dihapus karena
 * menjadi bukti alasan klinis di balik keputusan tersebut.
 */
class AuditBypass extends Model
{
    protected $table = 'apotek_audit_bypass';

    protected $fillable = [
        'episode_ref',
        'kode_barang',
        'nama_barang',
        'jenis_pelanggaran',
        'rincian',
        'alasan',
        'disetujui_oleh',
        'disetujui_pada',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rincian' => 'array',
            'disetujui_oleh' => 'integer',
            'disetujui_pada' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disetujui_oleh');
    }

    public function jenis(): ?PelanggaranKeselamatan
    {
        return PelanggaranKeselamatan::tryFrom($this->jenis_pelanggaran);
    }
}
