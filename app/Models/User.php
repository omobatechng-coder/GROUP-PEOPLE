<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'person_id',
        'name',
        'email',
        'password',
        'status',
        'invitation_token',
        'invitation_expires_at',
        'mfa_enabled',
        'mfa_secret',
        'mfa_confirmed_at',
        'last_login_at',
        'last_login_ip',
        'session_timeout_minutes',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'mfa_secret',
        'invitation_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'invitation_expires_at' => 'datetime',
            'mfa_enabled' => 'boolean',
            'mfa_secret' => 'encrypted',
            'mfa_confirmed_at' => 'datetime',
            'last_login_at' => 'datetime',
        ];
    }

    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }

    public function roleAssignments(): HasMany
    {
        return $this->hasMany(UserRoleAssignment::class)->with(['role', 'company', 'department']);
    }

    public function isGroupScoped(): bool
    {
        return $this->roleAssignments->contains(
            fn (UserRoleAssignment $a) => $a->role && $a->role->scope_level === 'group'
        );
    }

    public function hasRole(string|array $slugs): bool
    {
        $slugs = (array) $slugs;

        return $this->roleAssignments->contains(
            fn (UserRoleAssignment $a) => $a->role && in_array($a->role->slug, $slugs, true)
        );
    }

    public function primaryRole(): ?Role
    {
        $assignment = $this->roleAssignments->first();

        return $assignment?->role;
    }

    public function primaryRoleName(): string
    {
        return $this->primaryRole()?->name ?? 'Unassigned';
    }

    /**
     * Returns all company IDs this user is authorized to access.
     * Null means ALL companies (group-level access).
     */
    public function accessibleCompanyIds(): ?array
    {
        if ($this->isGroupScoped()) {
            return null;
        }

        $ids = $this->roleAssignments
            ->pluck('company_id')
            ->filter()
            ->unique()
            ->values()
            ->all();

        if (empty($ids) && $this->person_id) {
            $ids = Employment::where('person_id', $this->person_id)
                ->pluck('company_id')
                ->unique()
                ->values()
                ->all();
        }

        return $ids;
    }

    /**
     * Returns department IDs if user is strictly department-scoped, else null.
     */
    public function accessibleDepartmentIds(): ?array
    {
        if ($this->isGroupScoped()) {
            return null;
        }

        $hasCompanyWide = $this->roleAssignments->contains(
            fn (UserRoleAssignment $a) => $a->role && in_array($a->role->scope_level, ['group', 'company'], true)
        );

        if ($hasCompanyWide) {
            return null;
        }

        $deptIds = $this->roleAssignments
            ->pluck('department_id')
            ->filter()
            ->unique()
            ->values()
            ->all();

        return empty($deptIds) ? null : $deptIds;
    }

    public function isEmployeeOnly(): bool
    {
        return $this->roleAssignments->isNotEmpty()
            && $this->roleAssignments->every(fn (UserRoleAssignment $a) => $a->role?->slug === 'employee');
    }

    public function canAccessCompany(int $companyId): bool
    {
        $allowed = $this->accessibleCompanyIds();

        return $allowed === null || in_array($companyId, $allowed, true);
    }

    public function hasPermission(string $permission, ?int $companyId = null): bool
    {
        foreach ($this->roleAssignments as $assignment) {
            if (! $assignment->role) {
                continue;
            }
            if ($companyId !== null && $assignment->role->scope_level !== 'group' && (int) $assignment->company_id !== $companyId) {
                continue;
            }

            $perms = array_merge(
                $assignment->role->permissions ?? [],
                $assignment->custom_permissions ?? []
            );

            if (in_array('*', $perms, true) || in_array($permission, $perms, true)) {
                return true;
            }
        }

        return false;
    }

    public function requiresMfa(): bool
    {
        return $this->mfa_enabled || $this->roleAssignments->contains(
            fn (UserRoleAssignment $a) => $a->role && $a->role->requires_mfa
        );
    }
}
