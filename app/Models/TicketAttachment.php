<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TicketAttachment extends Model
{
    protected $fillable = ['ticket_id', 'message_id', 'file_path', 'original_name', 'mime_type', 'size_bytes'];
}
