<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DirectMessage extends Model
{
    protected $fillable = [
        'person_id',
        'company_id',
        'message_id',
        'sent_by',
        'channel',
        'is_test',
        'recipient_address',
        'body',
        'template_name',
        'provider',
        'provider_message_id',
        'idempotency_key',
        'status',
        'failure_reason',
        'provider_response',
        'submitted_at',
        'sent_at',
        'delivered_at',
        'read_at',
        'failed_at',
    ];

    protected function casts(): array
    {
        return [
            'is_test' => 'boolean',
            'provider_response' => 'array',
            'submitted_at' => 'datetime',
            'sent_at' => 'datetime',
            'delivered_at' => 'datetime',
            'read_at' => 'datetime',
            'failed_at' => 'datetime',
        ];
    }

    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function broadcast(): BelongsTo
    {
        return $this->belongsTo(Message::class, 'message_id');
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by');
    }
}
