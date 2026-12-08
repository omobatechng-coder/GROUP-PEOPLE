<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Celebration extends Model
{
    protected $fillable = [
        'person_id',
        'company_id',
        'type',
        'celebration_date',
        'year',
        'title',
        'message_body',
        'template_key',
        'card_config',
        'approval_status',
        'approved_by',
        'approved_at',
        'rejection_reason',
        'scheduled_for',
        'whatsapp_status',
        'email_status',
        'delivery_log',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'celebration_date' => 'date',
            'card_config' => 'array',
            'approved_at' => 'datetime',
            'scheduled_for' => 'datetime',
            'delivery_log' => 'array',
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

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
