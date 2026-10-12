<?php

namespace App\Traits;

use Illuminate\Support\Facades\Auth;

trait HasUserInput
{
    /**
     * Boot the trait - Auto fill user_input saat create/update
     */
    protected static function bootHasUserInput(): void
    {
        // Saat create record baru
        static::creating(function ($model) {
            if (Auth::check() && empty($model->user_input)) {
                $model->user_input = Auth::user()->name;
            }
        });

        // Saat update record (opsional - uncomment jika ingin track user terakhir update)
        static::updating(function ($model) {
            if (Auth::check() && $model->isDirty() && ! $model->isDirty('user_input')) {
                $model->user_input = Auth::user()->name;
            }
        });
    }
}
