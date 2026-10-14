<?php

namespace App\Models\Operasional;

use Database\Factories\Operasional\BankDarahFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Stok kantong darah per golongan, rhesus, dan komponen.
 */
class BankDarah extends Model
{
    /** @use HasFactory<BankDarahFactory> */
    use HasFactory;

    protected $table = 'bank_darahs';

    protected $fillable = [
        'golongan',
        'rhesus',
        'komponen',
        'jumlah_kantong',
        'kedaluwarsa',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jumlah_kantong' => 'integer',
            'kedaluwarsa' => 'date',
        ];
    }

    protected static function newFactory(): BankDarahFactory
    {
        return BankDarahFactory::new();
    }
}
