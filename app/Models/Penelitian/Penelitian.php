<?php

namespace App\Models\Penelitian;

use Database\Factories\Penelitian\PenelitianFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Usulan dan pelaksanaan penelitian klinik.
 */
class Penelitian extends Model
{
    /** @use HasFactory<PenelitianFactory> */
    use HasFactory;

    protected $table = 'penelitians';

    protected $fillable = [
        'judul',
        'ketua_id',
        'status',
        'tanggal_mulai',
        'tanggal_selesai',
        'catatan',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
        ];
    }

    protected static function newFactory(): PenelitianFactory
    {
        return PenelitianFactory::new();
    }
}
