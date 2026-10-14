<?php

namespace App\Models\Prog;

use App\Models\Module\Pasien\Pasien;
use Database\Factories\Prog\KiaRegisterFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Register ibu KIA: kehamilan/nifas yang dipantau puskesmas.
 */
class KiaRegister extends Model
{
    /** @use HasFactory<KiaRegisterFactory> */
    use HasFactory;

    protected $table = 'kia_registers';

    protected $fillable = [
        'pasien_id',
        'nama_ibu',
        'hpht',
        'hpl',
        'status',
        'risiko',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'pasien_id' => 'integer',
            'hpht' => 'date',
            'hpl' => 'date',
        ];
    }

    protected static function newFactory(): KiaRegisterFactory
    {
        return KiaRegisterFactory::new();
    }

    /**
     * @return HasMany<KiaKunjungan, $this>
     */
    public function kunjungans(): HasMany
    {
        return $this->hasMany(KiaKunjungan::class, 'register_id');
    }

    /**
     * @return BelongsTo<Pasien, $this>
     */
    public function pasien(): BelongsTo
    {
        return $this->belongsTo(Pasien::class, 'pasien_id');
    }
}
