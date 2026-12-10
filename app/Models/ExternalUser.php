<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExternalUser extends Model
{
    protected $fillable = ['platform_slug', 'external_id', 'name', 'email', 'phone', 'metadata'];

    protected $casts = [
        'metadata' => 'array',
    ];
}
