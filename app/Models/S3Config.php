<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class S3Config extends Model
{
    protected $table = 's3_configs';

    protected $fillable = [
        'name',
        'endpoint',
        'bucket',
        'directory',
        'access_key_id',
        'secret_access_key',
        'is_active',
        'max_size',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'max_size' => 'integer',
    ];

    /**
     * The "booted" method of the model.
     */
    protected static function booted()
    {
        static::saved(function ($model) {
            Cache::forget('s3_config_' . $model->name);
            
            // Clear merged swagger caches for all nodes
            try {
                BackendConfig::clearSwaggerCache();
            } catch (\Exception $e) {
                // Ignore errors if table doesn't exist yet
            }
        });

        static::deleted(function ($model) {
            Cache::forget('s3_config_' . $model->name);
            
            // Clear merged swagger caches for all nodes
            try {
                BackendConfig::clearSwaggerCache();
            } catch (\Exception $e) {
                // Ignore errors
            }
        });
    }
}
