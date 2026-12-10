<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WaChatLog extends Model
{
    protected $fillable = [
        'wa_queue_ticket_id',
        'sender_type',
        'sender_phone',
        'sender_name',
        'message',
    ];

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(WaQueueTicket::class, 'wa_queue_ticket_id');
    }
}
