<?php

namespace App\Models\Module\Keselamatan;

use Illuminate\Database\Eloquent\Model;

class AuditBundle extends Model
{
    protected $fillable = ['nama', 'kode', 'deskripsi', 'aktif'];

    protected function casts(): array
    {
        return ['aktif' => 'boolean'];
    }

    public function items()
    {
        return $this->hasMany(AuditBundleItem::class)->orderBy('urutan');
    }

    public function hasils()
    {
        return $this->hasMany(AuditBundleHasil::class);
    }
}
