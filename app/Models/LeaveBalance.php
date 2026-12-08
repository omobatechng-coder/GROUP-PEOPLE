<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaveBalance extends Model
{
    protected $fillable = [
        'person_id',
        'company_id',
        'year',
        'leave_type',
        'entitled_days',
        'used_days',
    ];

    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function getRemainingDaysAttribute(): int
    {
        return max(0, (int) $this->entitled_days - (int) $this->used_days);
    }
}
