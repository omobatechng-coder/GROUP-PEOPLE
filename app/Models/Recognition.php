<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Recognition extends Model
{
    protected $fillable = [
        'person_id',
        'company_id',
        'nominated_by',
        'category',
        'title',
        'description',
        'award_date',
        'approval_status',
        'approved_by',
        'approved_at',
        'certificate_code',
    ];

    protected function casts(): array
    {
        return [
            'award_date' => 'date',
            'approved_at' => 'datetime',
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

    public function nominator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'nominated_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
