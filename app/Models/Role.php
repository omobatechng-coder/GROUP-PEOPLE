<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    protected $fillable = [
        'slug',
        'name',
        'scope_level',
        'description',
        'permissions',
        'requires_mfa',
    ];

    protected function casts(): array
    {
        return [
            'permissions' => 'array',
            'requires_mfa' => 'boolean',
        ];
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(UserRoleAssignment::class);
    }
}
