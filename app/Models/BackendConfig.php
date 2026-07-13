<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BackendConfig extends Model
{
    protected $fillable = [
        'name',
        'region',
        'api_url',
        'api_key',
        'is_active',
    ];
}
