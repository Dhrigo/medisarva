<?php

namespace App\Models\Forensik;

use Database\Factories\Forensik\VisumForensikFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Surat visum forensik untuk korban hidup maupun mati.
 */
class VisumForensik extends Model
{
    /** @use HasFactory<VisumForensikFactory> */
    use HasFactory;

    protected $table = 'visum_forensiks';

    protected $fillable = [
        'nama',
        'no_identitas',
        'tanggal',
        'jenis',
        'no_surat',
        'hasil',
        'dokter_id',
        'status',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'dokter_id' => 'integer',
        ];
    }

    protected static function newFactory(): VisumForensikFactory
    {
        return VisumForensikFactory::new();
    }
}
