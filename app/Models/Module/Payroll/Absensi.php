<?php

namespace App\Models\Module\Payroll;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Absensi harian satu pegawai: satu baris per user per tanggal.
 *
 * Status berupa kode `hadir`, `izin`, `sakit`, atau `bolos`; jam masuk dan
 * jam keluar boleh belum terisi bila pegawai belum lengkap mengabsen.
 */
class Absensi extends Model
{
    protected $table = 'absensis';

    /** @var list<string> */
    protected $fillable = [
        'user_id',
        'tanggal',
        'jam_masuk',
        'jam_keluar',
        'status',
        'catatan',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
