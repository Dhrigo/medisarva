<?php

namespace App\Models\Module\Master\Data\Medis;

use Illuminate\Database\Eloquent\Model;

class icd10_rule extends Model
{
    protected $table = 'icd10_rules';

    protected $fillable = [
        'icd10_id',
        'rules',
    ];

    protected $casts = [
        'rules' => 'array',
    ];

    /**
     * Relasi ke Icd10
     */
    public function icd10()
    {
        return $this->belongsTo(Icd10::class, 'icd10_id');
    }
}
