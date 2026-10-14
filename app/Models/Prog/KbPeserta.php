<?php

namespace App\Models\Prog;

use App\Models\Module\Pasien\Pasien;
use Database\Factories\Prog\KbPesertaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Peserta KB beserta jadwal kontrol ulangnya.
 */
class KbPeserta extends Model
{
    /** @use HasFactory<KbPesertaFactory> */
    use HasFactory;

    protected $table = 'kb_pesertas';

    protected $fillable = [
        'pasien_id',
        'metode',
        'tanggal_pasang',
        'kontrol_berikutnya',
        'status',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'pasien_id' => 'integer',
            'tanggal_pasang' => 'date',
            'kontrol_berikutnya' => 'date',
        ];
    }

    protected static function newFactory(): KbPesertaFactory
    {
        return KbPesertaFactory::new();
    }

    /**
     * @return BelongsTo<Pasien, $this>
     */
    public function pasien(): BelongsTo
    {
        return $this->belongsTo(Pasien::class, 'pasien_id');
    }
}
