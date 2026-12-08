<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Company extends Model
{
    protected $fillable = [
        'code',
        'name',
        'short_name',
        'legal_name',
        'registration_number',
        'address',
        'email',
        'phone',
        'logo_path',
        'primary_color',
        'secondary_color',
        'admin_name',
        'communication_sender_name',
        'communication_sender_email',
        'whatsapp_phone_number_id',
        'settings',
        'status',
        'is_demo',
    ];

    protected function casts(): array
    {
        return [
            'settings' => 'array',
            'is_demo' => 'boolean',
        ];
    }

    public function departments(): HasMany
    {
        return $this->hasMany(Department::class);
    }

    public function employments(): HasMany
    {
        return $this->hasMany(Employment::class);
    }

    public function activeEmployments(): HasMany
    {
        return $this->hasMany(Employment::class)->whereIn('employment_status', ['active', 'probation', 'on_leave']);
    }

    public function celebrations(): HasMany
    {
        return $this->hasMany(Celebration::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    public function logoUrl(): string
    {
        if ($this->logo_path) {
            if (str_starts_with($this->logo_path, '/') || str_starts_with($this->logo_path, 'http')) {
                return $this->logo_path;
            }
            return asset($this->logo_path);
        }

        return asset('images/teamhub-logo.svg');
    }
}
