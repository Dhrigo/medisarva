<?php

namespace App\Models\Master\GroupLab;

use App\Models\Lab\LabParameter;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Item extends Model
{
    protected $table = 'master_group_tindakan_labs';

    protected $fillable = ['group_id', 'parameter_id', 'urutan'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'urutan' => 'integer',
        ];
    }

    /**
     * Group tindakan lab yang memiliki item ini.
     *
     * @return BelongsTo<GroupLab, $this>
     */
    public function group(): BelongsTo
    {
        return $this->belongsTo(GroupLab::class, 'group_id');
    }

    /**
     * Parameter laboratorium yang dirujuk item ini.
     *
     * @return BelongsTo<LabParameter, $this>
     */
    public function parameter(): BelongsTo
    {
        return $this->belongsTo(LabParameter::class, 'parameter_id');
    }
}
