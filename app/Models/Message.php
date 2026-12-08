<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Message extends Model
{
    protected $fillable = [
        'company_id',
        'sender_id',
        'audience_type',
        'audience_filter',
        'channels',
        'subject',
        'body_html',
        'body_text',
        'attachment_path',
        'attachment_name',
        'require_acknowledgement',
        'status',
        'approved_by',
        'approved_at',
        'rejection_reason',
        'scheduled_at',
        'sent_at',
        'total_recipients',
    ];

    protected function casts(): array
    {
        return [
            'audience_filter' => 'array',
            'channels' => 'array',
            'require_acknowledgement' => 'boolean',
            'approved_at' => 'datetime',
            'scheduled_at' => 'datetime',
            'sent_at' => 'datetime',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function recipients(): HasMany
    {
        return $this->hasMany(MessageRecipient::class);
    }
}
