<?php

namespace App\Models\Operasional;

use Database\Factories\Operasional\LaundryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Arus linen kotor dan bersih per tanggal.
 */
class Laundry extends Model
{
    /** @use HasFactory<LaundryFactory> */
    use HasFactory;

    protected $table = 'laundries';

    protected $fillable = [
        'jenis_linen',
        'qty_kotor',
        'qty_bersih',
        'tanggal',
        'catatan',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'qty_kotor' => 'integer',
            'qty_bersih' => 'integer',
            'tanggal' => 'date',
        ];
    }

    protected static function newFactory(): LaundryFactory
    {
        return LaundryFactory::new();
    }
}
