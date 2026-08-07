<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserWarn extends Model
{
    use HasFactory;

    protected $table = 'user_warns';

    protected $fillable = [
        'user_id',
        'admin_id',
        'title',
        'content',
        'is_acknowledged',
        'acknowledged_at',
    ];

    protected function casts(): array
    {
        return [
            'is_acknowledged' => 'boolean',
            'acknowledged_at' => 'datetime',
        ];
    }

    /**
     * Get the target user who received the warning.
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Get the admin user who created the warning.
     */
    public function admin()
    {
        return $this->belongsTo(User::class, 'admin_id');
    }
}
