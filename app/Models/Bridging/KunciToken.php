<?php

namespace App\Models\Bridging;

use Illuminate\Database\Eloquent\Model;

/**
 * Kredensial token layanan eksternal.
 */
class KunciToken extends Model
{
    protected $table = 'bridging_token_kuncis';

    protected $fillable = [
        'sistem',
        'access_token',
        'kedaluwarsa',
        'metadata_lain',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kedaluwarsa' => 'datetime',
        ];
    }

    /**
     * Token masih layak dipakai bila kwitansi hidupnya lebih dari satu menit
     * atas waktu sekarang, antisipasi penundaan jaringan.
     */
    public function masihBerlaku(): bool
    {
        return $this->kedaluwarsa !== null
            && $this->access_token !== null
            && $this->kedaluwarsa->isFuture();
    }
}
