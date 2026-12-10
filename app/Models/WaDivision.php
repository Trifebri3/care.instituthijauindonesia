<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WaDivision extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'description',
        'program_id',
        'program_name',
        'requires_identity_verification',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'requires_identity_verification' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function subdivisions(): HasMany
    {
        return $this->hasMany(WaSubdivision::class)->orderBy('sort_order')->orderBy('id');
    }

    public function operators(): HasMany
    {
        return $this->hasMany(WaOperator::class)->orderBy('id');
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(WaQueueTicket::class);
    }
}
