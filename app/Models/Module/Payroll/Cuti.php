<?php

namespace App\Models\Module\Payroll;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Ajukan cuti pegawai pada rentang tanggal tertentu.
 *
 * Cuti baru selalu berstatus `menunggu` hingga disetujui.
 */
class Cuti extends Model
{
    protected $table = 'cutis';

    /**
     * Nilai bawaan sebelum tersimpan: cuti baru memang masih menunggu.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'menunggu',
    ];

    /** @var list<string> */
    protected $fillable = [
        'user_id',
        'mulai',
        'selesai',
        'jenis',
        'status',
        'catatan',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'mulai' => 'date',
            'selesai' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
