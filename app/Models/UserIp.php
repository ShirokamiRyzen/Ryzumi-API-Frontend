<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Support\Facades\Cache;

#[Fillable([
    'user_id',
    'ip_address',
    'label'
])]
class UserIp extends Model
{
    protected $table = 'user_ips';

    protected static function booted()
    {
        static::saved(function ($model) {
            Cache::forget('ip_auth_' . str_replace(':', '_', $model->ip_address));
        });

        static::deleted(function ($model) {
            Cache::forget('ip_auth_' . str_replace(':', '_', $model->ip_address));
        });
    }

    /**
     * Get the user that owns this IP.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
