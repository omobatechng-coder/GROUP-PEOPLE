<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Person extends Model
{
    protected $table = 'people';

    protected $fillable = [
        'staff_reference',
        'first_name',
        'middle_name',
        'last_name',
        'preferred_name',
        'gender',
        'date_of_birth',
        'birth_month',
        'birth_day',
        'marital_status',
        'nationality',
        'state_of_origin',
        'national_id_number',
        'nitf_number',
        'photo_path',
        'personal_email',
        'work_email',
        'phone_primary',
        'phone_secondary',
        'whatsapp_number',
        'sms_number',
        'address',
        'city',
        'state',
        'emergency_contact_name',
        'emergency_contact_relationship',
        'emergency_contact_phone',
        'qualifications',
        'whatsapp_opt_in',
        'whatsapp_opt_in_at',
        'whatsapp_opt_out_at',
        'sms_opt_in',
        'sms_opt_in_at',
        'sms_opt_out_at',
        'email_opt_in',
        'email_opt_in_at',
        'email_opt_out_at',
        'privacy_notice_accepted_at',
        'retention_until',
        'is_anonymized',
        'is_demo',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'national_id_number' => 'encrypted',
            'nitf_number' => 'encrypted',
            'qualifications' => 'array',
            'whatsapp_opt_in' => 'boolean',
            'whatsapp_opt_in_at' => 'datetime',
            'whatsapp_opt_out_at' => 'datetime',
            'sms_opt_in' => 'boolean',
            'sms_opt_in_at' => 'datetime',
            'sms_opt_out_at' => 'datetime',
            'email_opt_in' => 'boolean',
            'email_opt_in_at' => 'datetime',
            'email_opt_out_at' => 'datetime',
            'privacy_notice_accepted_at' => 'datetime',
            'retention_until' => 'date',
            'is_anonymized' => 'boolean',
            'is_demo' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Person $person) {
            if ($person->date_of_birth) {
                $person->birth_month = (int) $person->date_of_birth->format('n');
                $person->birth_day = (int) $person->date_of_birth->format('j');
            }
        });
    }

    public function getFullNameAttribute(): string
    {
        return trim(implode(' ', array_filter([
            $this->first_name,
            $this->middle_name,
            $this->last_name,
        ])));
    }

    public function getDisplayNameAttribute(): string
    {
        return $this->preferred_name
            ? "{$this->preferred_name} {$this->last_name}"
            : "{$this->first_name} {$this->last_name}";
    }

    public function getInitialsAttribute(): string
    {
        return strtoupper(
            mb_substr($this->first_name ?? '', 0, 1).mb_substr($this->last_name ?? '', 0, 1)
        );
    }

    public function getBirthdayMonthDayAttribute(): ?string
    {
        if (! $this->birth_month || ! $this->birth_day) {
            return null;
        }

        return now()->setDate(2024, $this->birth_month, $this->birth_day)->format('M j');
    }

    public function photoUrl(): ?string
    {
        if (! $this->photo_path) {
            return null;
        }
        if (str_starts_with($this->photo_path, '/') || str_starts_with($this->photo_path, 'http')) {
            return $this->photo_path;
        }
        if (str_starts_with($this->photo_path, 'images/')) {
            return asset($this->photo_path);
        }

        return route('employees.photo', $this->id);
    }

    public function user(): HasOne
    {
        return $this->hasOne(User::class);
    }

    public function employments(): HasMany
    {
        return $this->hasMany(Employment::class)->with(['company', 'department']);
    }

    public function primaryEmployment(): HasOne
    {
        return $this->hasOne(Employment::class)->orderByDesc('is_primary')->latest('start_date');
    }

    public function movements(): HasMany
    {
        return $this->hasMany(EmploymentMovement::class)->latest('effective_date');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class)->latest();
    }

    public function leaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class)->latest();
    }

    public function leaveBalances(): HasMany
    {
        return $this->hasMany(LeaveBalance::class);
    }

    public function trainingRecords(): HasMany
    {
        return $this->hasMany(TrainingRecord::class)->latest('assigned_date');
    }

    public function performanceReviews(): HasMany
    {
        return $this->hasMany(PerformanceReview::class)->latest();
    }

    public function celebrations(): HasMany
    {
        return $this->hasMany(Celebration::class)->latest('celebration_date');
    }

    public function recognitions(): HasMany
    {
        return $this->hasMany(Recognition::class)->latest();
    }

    public function messageRecipients(): HasMany
    {
        return $this->hasMany(MessageRecipient::class)->latest();
    }

    public function directMessages(): HasMany
    {
        return $this->hasMany(DirectMessage::class)->latest();
    }

    public function profileChangeRequests(): HasMany
    {
        return $this->hasMany(ProfileChangeRequest::class)->latest();
    }
}
