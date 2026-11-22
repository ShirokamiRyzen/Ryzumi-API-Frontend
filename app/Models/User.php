<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['username', 'email', 'google_id', 'google_email', 'phone', 'password', 'role', 'plan_id', 'plan_expired_at', 'max_whitelist_ips', 'limit_per_minute', 'limit_per_day', 'is_suspended', 'suspended_note'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The "booted" method of the model.
     */
    protected static function booted()
    {
        static::creating(function ($user) {
            if ($user->email_verified_at && !$user->plan_id) {
                $defaultPlan = \App\Models\Plan::where('is_default', true)->first();
                if ($defaultPlan) {
                    $user->plan_id = $defaultPlan->id;
                }
            }
        });

        static::updating(function ($user) {
            if ($user->isDirty('email_verified_at') && $user->email_verified_at && !$user->plan_id) {
                $defaultPlan = \App\Models\Plan::where('is_default', true)->first();
                if ($defaultPlan) {
                    $user->plan_id = $defaultPlan->id;
                }
            }
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'plan_expired_at' => 'datetime',
            'is_suspended' => 'boolean',
        ];
    }

    /**
     * Get the plan associated with the user.
     */
    public function plan()
    {
        return $this->belongsTo(Plan::class);
    }

    /**
     * Get the whitelisted IPs for the user.
     */
    public function ips()
    {
        return $this->hasMany(UserIp::class);
    }

    /**
     * Get all warnings issued to this user.
     */
    public function warns()
    {
        return $this->hasMany(UserWarn::class, 'user_id');
    }

    /**
     * Get unacknowledged warnings issued to this user.
     */
    public function unacknowledgedWarns()
    {
        return $this->hasMany(UserWarn::class, 'user_id')->where('is_acknowledged', false);
    }

    /**
     * Get the effective max whitelist IPs for the user (taking override or default plan value).
     */
    public function getEffectiveMaxWhitelistIps(): int
    {
        if (!is_null($this->max_whitelist_ips)) {
            return $this->max_whitelist_ips;
        }
        return $this->plan ? $this->plan->max_whitelist_ips : 0;
    }

    /**
     * Get the effective limit per minute for the user.
     */
    public function getEffectiveLimitPerMinute(): int
    {
        if (!is_null($this->limit_per_minute)) {
            return $this->limit_per_minute;
        }
        return $this->plan ? $this->plan->limit_per_minute : 0;
    }

    /**
     * Get the effective limit per day for the user.
     */
    public function getEffectiveLimitPerDay(): int
    {
        if (!is_null($this->limit_per_day)) {
            return $this->limit_per_day;
        }
        return $this->plan ? $this->plan->limit_per_day : 0;
    }

    /**
     * Check if the user's plan is expired.
     */
    public function isPlanExpired(): bool
    {
        if ($this->plan && $this->plan->duration_type === 'lifetime') {
            return false;
        }
        if (!$this->plan_expired_at) {
            return false;
        }
        return now()->gt($this->plan_expired_at);
    }

    /**
     * Check if the user has a password set.
     */
    public function hasPassword(): bool
    {
        return !empty($this->password);
    }

    /**
     * Check if the user has a Google account linked.
     */
    public function hasGoogleLinked(): bool
    {
        return !empty($this->google_id);
    }

    /**
     * Get the user's avatar URL from Gravatar if exists, otherwise null.
     */
    public function getAvatarUrl(): ?string
    {
        $email = strtolower(trim($this->email));
        $hash = hash('sha256', $email);
        return "https://www.gravatar.com/avatar/{$hash}?d=404";
    }
}
