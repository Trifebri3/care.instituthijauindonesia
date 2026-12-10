<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CareAuditLog extends Model
{
    public $timestamps = false;

    protected $fillable = ['actor_id', 'action', 'target_type', 'target_id', 'details_json', 'ip_address', 'created_at'];

    protected $casts = [
        'details_json' => 'array',
        'created_at' => 'datetime',
    ];
}
