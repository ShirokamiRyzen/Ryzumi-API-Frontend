<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Support\Facades\Cache;

#[Fillable([
    'user_id',
    'ip_address',
    'label',
    'cooldown_until'
])]
class UserIp extends Model
{
    protected $table = 'user_ips';

    protected function casts(): array
    {
        return [
            'cooldown_until' => 'datetime',
        ];
    }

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
     * Check if this IP slot is currently in cooldown period.
     */
    public function isOnCooldown(): bool
    {
        return !is_null($this->cooldown_until) && now()->lt($this->cooldown_until);
    }

    /**
     * Get remaining cooldown time formatted for humans (e.g., '47h 30m' or '15m').
     */
    public function getRemainingCooldownForHumans(): ?string
    {
        if (!$this->isOnCooldown()) {
            return null;
        }

        $now = now();
        $diffHours = (int) $now->diffInHours($this->cooldown_until);
        $diffMinutes = (int) ($now->diffInMinutes($this->cooldown_until) % 60);

        if ($diffHours > 0) {
            return $diffHours . 'h ' . ($diffMinutes > 0 ? $diffMinutes . 'm' : '');
        }

        return max(1, $diffMinutes) . 'm';
    }

    /**
     * Get the user that owns this IP.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
