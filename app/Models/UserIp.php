<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Attributes\Fillable;

#[Fillable([
    'user_id',
    'ip_address',
    'label'
])]
class UserIp extends Model
{
    protected $table = 'user_ips';

    /**
     * Get the user that owns this IP.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
