<?php

namespace App\Models\Module\Master\Data\Umum;

use App\Models\Module\Master\Data\Medis\Poli;
use App\Models\Module\SDM\Dokter;
use Illuminate\Database\Eloquent\Model;

class MonitorLoket extends Model
{
    protected $table = 'monitor_lokets';

    protected $fillable = [
        'nama',
        'kategori',
        'poli_id',
        'dokter_id',
        'is_active',
        'urutan',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'urutan' => 'integer',
    ];

    /**
     * Relasi dengan Poli (untuk kategori pendaftaran)
     */
    /**
     * Relasi dengan Poli (Many to Many)
     */
    public function polis()
    {
        return $this->belongsToMany(Poli::class, 'monitor_loket_poli', 'monitor_loket_id', 'poli_id');
    }

    /**
     * @deprecated Use polis() instead. Kept for backward compatibility if needed temporarily.
     */
    public function poli()
    {
        return $this->belongsTo(Poli::class, 'poli_id', 'id');
    }

    /**
     * Relasi dengan Dokter (untuk kategori dokter)
     */
    public function dokter()
    {
        return $this->belongsTo(Dokter::class, 'dokter_id', 'id');
    }

    /**
     * Scope untuk loket aktif saja
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope untuk kategori tertentu
     */
    public function scopeKategori($query, $kategori)
    {
        return $query->where('kategori', $kategori);
    }
}
