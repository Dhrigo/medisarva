<?php

namespace App\Models\Module\Keselamatan;

use Illuminate\Database\Eloquent\Model;

class AuditBundleHasil extends Model
{
    protected $fillable = [
        'audit_bundle_id',
        'tanggal',
        'lokasi',
        'nomor_register',
        'jawaban',
        'skor_persen',
        'catatan',
        'petugas_id',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'jawaban' => 'array',
            'skor_persen' => 'integer',
        ];
    }

    public function bundle()
    {
        return $this->belongsTo(AuditBundle::class, 'audit_bundle_id');
    }
}
