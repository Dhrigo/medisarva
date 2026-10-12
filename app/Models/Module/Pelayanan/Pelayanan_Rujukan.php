<?php

namespace App\Models\Module\Pelayanan;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pelayanan_Rujukan extends Model
{
    use HasFactory;

    protected $table = 'pelayanan_rujukan';

    protected $fillable = [
        'nomor_rm',
        'nomor_register',
        'penjamin',
        'tanggal_rujukan',
        'user_input_id',
        'user_input_name',
    ];

    protected $casts = [
        'tanggal_rujukan' => 'date',
    ];

    /**
     * Relationship: Pelayanan Rujukan has many Details
     */
    public function details(): HasMany
    {
        return $this->hasMany(Pelayanan_Rujukan_Detail::class, 'pelayanan_rujukan_id');
    }

    /**
     * Get the latest detail
     */
    public function latestDetail()
    {
        return $this->hasOne(Pelayanan_Rujukan_Detail::class, 'pelayanan_rujukan_id')->latestOfMany();
    }
}
