<?php

namespace App\Models\Module\Keselamatan;

use Illuminate\Database\Eloquent\Model;

class AuditBundleItem extends Model
{
    protected $fillable = ['audit_bundle_id', 'pertanyaan', 'urutan', 'aktif'];

    protected function casts(): array
    {
        return ['aktif' => 'boolean', 'urutan' => 'integer'];
    }

    public function bundle()
    {
        return $this->belongsTo(AuditBundle::class, 'audit_bundle_id');
    }
}
