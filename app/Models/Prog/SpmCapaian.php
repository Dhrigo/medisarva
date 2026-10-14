<?php

namespace App\Models\Prog;

use Database\Factories\Prog\SpmCapaianFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Capaian SPM per indikator + periode bulanan (YYYY-MM).
 */
class SpmCapaian extends Model
{
    /** @use HasFactory<SpmCapaianFactory> */
    use HasFactory;

    protected $table = 'spm_capaians';

    protected $fillable = [
        'indikator',
        'target',
        'capaian',
        'periode',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'target' => 'float',
            'capaian' => 'float',
        ];
    }

    protected static function newFactory(): SpmCapaianFactory
    {
        return SpmCapaianFactory::new();
    }
}
