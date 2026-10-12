<?php

namespace App\Models\Module\Pasien;

use App\Traits\HasUserInput;
use Illuminate\Database\Eloquent\Model;

class Pasien_History extends Model
{
    use HasUserInput;

    protected $table = 'pasien_histories';

    protected $fillable = [
        'user_input',
        'no_rm',
        'nama',
        'history',
    ];

    protected $casts = [
        'history' => 'array',
    ];

    public function pasien()
    {
        return $this->belongsTo(Pasien::class, 'no_rm', 'no_rm');
    }
}
