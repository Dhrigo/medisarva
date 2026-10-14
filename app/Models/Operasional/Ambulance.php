<?php

namespace App\Models\Operasional;

use Database\Factories\Operasional\AmbulanceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Armada ambulance beserta status dan tarif per km.
 */
class Ambulance extends Model
{
    /** @use HasFactory<AmbulanceFactory> */
    use HasFactory;

    protected $table = 'ambulances';

    protected $fillable = [
        'nopol',
        'supir',
        'status',
        'tarif_per_km',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tarif_per_km' => 'decimal:2',
        ];
    }

    protected static function newFactory(): AmbulanceFactory
    {
        return AmbulanceFactory::new();
    }
}
