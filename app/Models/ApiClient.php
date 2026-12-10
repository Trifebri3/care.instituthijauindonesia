<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApiClient extends Model
{
    protected $fillable = ['name', 'platform_slug', 'api_key_hash', 'api_key_prefix', 'webhook_url', 'is_active'];

    protected $casts = [
        'is_active' => 'boolean',
    ];
}
