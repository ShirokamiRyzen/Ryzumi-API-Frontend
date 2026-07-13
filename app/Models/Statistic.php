<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Statistic extends Model
{
    protected $fillable = [
        'total_requests',
        'daily_requests',
        'total_endpoints',
    ];
}
