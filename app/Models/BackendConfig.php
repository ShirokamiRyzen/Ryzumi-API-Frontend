<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use \Illuminate\Support\Facades\Cache;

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
            Cache::forget('active_backend_nodes_v2');
        });

        static::deleted(function () {
            Cache::forget('active_backend_nodes_v2');
        });
    }
}
