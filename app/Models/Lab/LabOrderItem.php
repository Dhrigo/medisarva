<?php

namespace App\Models\Lab;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LabOrderItem extends Model
{
    protected $table = 'lab_order_items';

    protected $fillable = [
        'lab_order_id',
        'nama',
        'bidang',
        'sub_bidang',
        'parameter_ids',
        'status',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'parameter_ids' => 'array',
        ];
    }

    /**
     * @return BelongsTo<LabOrder, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(LabOrder::class, 'lab_order_id');
    }

    /**
     * @return HasMany<LabHasil, $this>
     */
    public function hasil(): HasMany
    {
        return $this->hasMany(LabHasil::class, 'lab_order_item_id');
    }
}
