<?php

namespace App\Models\Residensi;

use Database\Factories\Residensi\LogbookResidensiFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Catatan kegiatan residen yang menunggu verifikasi pembimbing.
 */
class LogbookResidensi extends Model
{
    /** @use HasFactory<LogbookResidensiFactory> */
    use HasFactory;

    protected $table = 'residensi_logbooks';

    protected $fillable = [
        'jadwal_id',
        'kegiatan',
        'diverifikasi',
        'diverifikasi_oleh',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'diverifikasi' => 'boolean',
        ];
    }

    protected static function newFactory(): LogbookResidensiFactory
    {
        return LogbookResidensiFactory::new();
    }

    /**
     * @return BelongsTo<JadwalResidensi, $this>
     */
    public function jadwal(): BelongsTo
    {
        return $this->belongsTo(JadwalResidensi::class, 'jadwal_id');
    }
}
