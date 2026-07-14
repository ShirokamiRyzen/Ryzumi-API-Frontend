<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Attributes\Fillable;

#[Fillable([
    'name',
    'price',
    'duration_type',
    'duration_value',
    'max_whitelist_ips',
    'limit_per_minute',
    'limit_per_day',
    'is_default'
])]
class Plan extends Model
{
    protected $casts = [
        'is_default' => 'boolean',
        'duration_value' => 'integer',
        'max_whitelist_ips' => 'integer',
        'limit_per_minute' => 'integer',
        'limit_per_day' => 'integer',
    ];

    /**
     * Get the users that belong to this plan.
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * Get the category plans linked to this plan.
     */
    public function categoryPlans(): HasMany
    {
        return $this->hasMany(CategoryPlan::class);
    }
}
