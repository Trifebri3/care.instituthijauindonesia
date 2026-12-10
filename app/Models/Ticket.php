<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Ticket extends Model
{
    public const STATUSES = [
        'new',
        'assigned',
        'in_progress',
        'waiting_user',
        'waiting_internal',
        'resolved',
        'closed',
        'reopened',
    ];

    public const PRIORITIES = ['low', 'normal', 'high', 'urgent'];

    protected $fillable = [
        'ticket_number',
        'source_platform',
        'api_client_id',
        'external_user_id',
        'requester_name',
        'requester_email',
        'requester_phone',
        'service_category_id',
        'department_id',
        'assigned_to_user_id',
        'subject',
        'description',
        'context_json',
        'priority',
        'status',
        'sla_due_at',
        'first_responded_at',
        'resolved_at',
        'closed_at',
        'dedup_hash',
    ];

    protected $casts = [
        'context_json' => 'array',
        'sla_due_at' => 'datetime',
        'first_responded_at' => 'datetime',
        'resolved_at' => 'datetime',
        'closed_at' => 'datetime',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(ServiceCategory::class, 'service_category_id');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function assignedAgent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to_user_id');
    }

    public function externalUser(): BelongsTo
    {
        return $this->belongsTo(ExternalUser::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(TicketMessage::class)->orderBy('id');
    }

    public function internalNotes(): HasMany
    {
        return $this->hasMany(TicketInternalNote::class)->latest('id');
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(TicketStatusHistory::class)->latest('id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(TicketAttachment::class)->latest('id');
    }

    public function feedback(): HasOne
    {
        return $this->hasOne(TicketFeedback::class);
    }

    public function isSlaBreached(): bool
    {
        if (in_array($this->status, ['resolved', 'closed'], true)) {
            return false;
        }
        return $this->sla_due_at !== null && now()->greaterThan($this->sla_due_at);
    }
}
