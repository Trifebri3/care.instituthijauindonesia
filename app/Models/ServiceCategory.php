<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceCategory extends Model
{
    protected $fillable = [
        'slug',
        'name',
        'description',
        'default_department_id',
        'default_priority',
        'sla_first_response_minutes',
        'sla_resolution_minutes',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'default_department_id');
    }
}
