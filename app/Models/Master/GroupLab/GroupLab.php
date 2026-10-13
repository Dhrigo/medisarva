<?php

namespace App\Models\Master\GroupLab;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GroupLab extends Model
{
    protected $table = 'master_group_labs';

    protected $fillable = ['nama'];

    /**
     * Item tindakan yang tergabung dalam group ini.
     *
     * @return HasMany<Item, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(Item::class, 'group_id');
    }
}
