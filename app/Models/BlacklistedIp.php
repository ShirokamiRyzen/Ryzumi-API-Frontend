<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class BlacklistedIp extends Model
{
    protected $fillable = ['ip_address', 'reason'];

    protected static function booted()
    {
        static::saved(function ($model) {
            Cache::forget('ip_blacklisted_' . str_replace(':', '_', $model->ip_address));
        });

        static::deleted(function ($model) {
            Cache::forget('ip_blacklisted_' . str_replace(':', '_', $model->ip_address));
        });
    }
}
