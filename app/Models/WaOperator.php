<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WaOperator extends Model
{
    protected $fillable = [
        'wa_division_id',
        'wa_subdivision_id',
        'user_id',
        'name',
        'phone',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function division(): BelongsTo
    {
        return $this->belongsTo(WaDivision::class, 'wa_division_id');
    }

    public function subdivision(): BelongsTo
    {
        return $this->belongsTo(WaSubdivision::class, 'wa_subdivision_id');
    }
}
