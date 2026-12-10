<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WaQueueTicket extends Model
{
    protected $fillable = [
        'ticket_number',
        'queue_number',
        'queue_date',
        'sender_phone',
        'sender_name',
        'verified_user_id',
        'verified_name',
        'verified_email',
        'verified_nip',
        'wa_division_id',
        'wa_subdivision_id',
        'state',
        'initial_question',
        'assigned_operator_id',
        'assigned_operator_name',
        'assigned_operator_phone',
        'closing_comment',
        'started_serving_at',
        'closed_at',
        'last_message_at',
    ];

    protected $casts = [
        'queue_date' => 'date',
        'started_serving_at' => 'datetime',
        'closed_at' => 'datetime',
        'last_message_at' => 'datetime',
    ];

    public function division(): BelongsTo
    {
        return $this->belongsTo(WaDivision::class, 'wa_division_id');
    }

    public function subdivision(): BelongsTo
    {
        return $this->belongsTo(WaSubdivision::class, 'wa_subdivision_id');
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(WaOperator::class, 'assigned_operator_id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(WaChatLog::class)->orderBy('id');
    }
}
