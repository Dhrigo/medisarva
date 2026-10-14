<?php

namespace App\Models\Prog;

use Database\Factories\Prog\GiziAcuanFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Acuan tumbuh median BB/TB per bulan usia (0-60) per jenis kelamin.
 */
class GiziAcuan extends Model
{
    /** @use HasFactory<GiziAcuanFactory> */
    use HasFactory;

    protected $table = 'gizi_acuans';

    protected $fillable = [
        'bulan',
        'bb_median_l',
        'bb_median_p',
        'tb_median_l',
        'tb_median_p',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'bulan' => 'integer',
            'bb_median_l' => 'float',
            'bb_median_p' => 'float',
            'tb_median_l' => 'float',
            'tb_median_p' => 'float',
        ];
    }

    protected static function newFactory(): GiziAcuanFactory
    {
        return GiziAcuanFactory::new();
    }
}
