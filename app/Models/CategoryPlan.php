<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Support\Facades\Cache;

#[Fillable([
    'category',
    'plan_id'
])]
class CategoryPlan extends Model
{
    protected $table = 'category_plans';

    protected static function booted()
    {
        static::saved(function ($model) {
            Cache::forget('cat_plans_' . $model->category);
        });

        static::deleted(function ($model) {
            Cache::forget('cat_plans_' . $model->category);
        });
    }

    /**
     * Get the plan that this permission belongs to.
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }
}
