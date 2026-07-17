<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BackendConfig extends Model
{
    protected $fillable = [
        'name',
        'region',
        'api_url',
        'api_key',
        'is_active',
    ];

    /**
     * The "booted" method of the model.
     */
    protected static function booted()
    {
        static::saved(function () {
            \Illuminate\Support\Facades\Cache::forget('active_backend_nodes');
        });

        static::deleted(function () {
            \Illuminate\Support\Facades\Cache::forget('active_backend_nodes');
        });
    }
}
