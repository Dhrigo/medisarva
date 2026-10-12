<?php

namespace App\Models\Module\Antrian;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LoketAssignment extends Model
{
    use HasFactory;

    protected $table = 'loket_assignments';

    protected $fillable = [
        'nomor_register',
        'monitor_loket_id',
        'status',
        'assigned_at',
    ];

    protected $casts = [
        'assigned_at' => 'datetime',
        'status' => 'integer',
    ];

    // Relasi ke MonitorLoket
    public function monitorLoket()
    {
        return $this->belongsTo(\App\Models\Module\Master\Data\Umum\MonitorLoket::class, 'monitor_loket_id');
    }

    // Relasi ke Pendaftaran
    public function pendaftaran()
    {
        return $this->belongsTo(\App\Models\Module\Pemdaftaran\Pendaftaran::class, 'nomor_register', 'nomor_register');
    }
}
