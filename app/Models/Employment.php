<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Employment extends Model
{
    protected $fillable = [
        'person_id',
        'company_id',
        'department_id',
        'staff_id',
        'job_title',
        'employment_type',
        'employment_status',
        'work_location',
        'start_date',
        'confirmation_date',
        'end_date',
        'exit_reason',
        'reporting_manager_id',
        'is_primary',
        'onboarding_status',
        'offboarding_status',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'confirmation_date' => 'date',
            'end_date' => 'date',
            'is_primary' => 'boolean',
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

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function reportingManager(): BelongsTo
    {
        return $this->belongsTo(Person::class, 'reporting_manager_id');
    }

    public function onboardingTasks(): HasMany
    {
        return $this->hasMany(OnboardingTask::class);
    }

    public function offboardingCase(): HasOne
    {
        return $this->hasOne(OffboardingCase::class);
    }
}
