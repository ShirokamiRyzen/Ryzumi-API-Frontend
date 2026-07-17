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
        });

        static::deleted(function ($model) {
            \Illuminate\Support\Facades\Cache::forget('s3_config_' . $model->name);
        });
    }
}
