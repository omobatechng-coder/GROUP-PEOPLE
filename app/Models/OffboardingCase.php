<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OffboardingCase extends Model
{
    protected $fillable = [
        'employment_id',
        'company_id',
        'person_id',
        'exit_date',
        'exit_type',
        'handover_tasks',
        'document_checklist',
        'property_checklist',
        'account_deactivated',
        'retention_until',
        'approval_status',
        'approved_by',
        'approved_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'exit_date' => 'date',
            'retention_until' => 'date',
            'handover_tasks' => 'array',
            'document_checklist' => 'array',
            'property_checklist' => 'array',
            'account_deactivated' => 'boolean',
            'approved_at' => 'datetime',
        ];
    }

    public function employment(): BelongsTo
    {
        return $this->belongsTo(Employment::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
