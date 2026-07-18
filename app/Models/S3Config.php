<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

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
            \Illuminate\Support\Facades\Cache::forget('s3_config_' . $model->name);
            
            // Clear merged swagger caches for all nodes
            try {
                $nodes = \App\Models\BackendConfig::all();
                foreach ($nodes as $node) {
                    \Illuminate\Support\Facades\Cache::forget('swagger_data_merged_' . $node->id);
                    \Illuminate\Support\Facades\Cache::forget('swagger_tags_merged_' . $node->id);
                }
            } catch (\Exception $e) {
                // Ignore errors if table doesn't exist yet
            }
        });

        static::deleted(function ($model) {
            \Illuminate\Support\Facades\Cache::forget('s3_config_' . $model->name);
            
            // Clear merged swagger caches for all nodes
            try {
                $nodes = \App\Models\BackendConfig::all();
                foreach ($nodes as $node) {
                    \Illuminate\Support\Facades\Cache::forget('swagger_data_merged_' . $node->id);
                    \Illuminate\Support\Facades\Cache::forget('swagger_tags_merged_' . $node->id);
                }
            } catch (\Exception $e) {
                // Ignore errors
            }
        });
    }
}
