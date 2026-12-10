<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TicketStatusHistory extends Model
{
    public $timestamps = false;

    protected $fillable = ['ticket_id', 'from_status', 'to_status', 'changed_by_user_id', 'note', 'created_at'];

    protected $casts = [
        'created_at' => 'datetime',
    ];
}
