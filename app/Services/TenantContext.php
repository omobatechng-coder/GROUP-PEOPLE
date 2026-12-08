<?php

namespace App\Services;

use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class TenantContext
{
    public function user(): ?User
    {
        return auth()->user();
    }

    /**
     * Returns allowed company IDs for current user (null = all companies).
     */
    public function allowedCompanyIds(): ?array
    {
        $user = $this->user();
        if (! $user) {
            return [];
        }

        return $user->accessibleCompanyIds();
    }

    /**
     * Returns the currently selected company ID filter (null = All Companies, only valid for group-scoped users).
     */
    public function activeCompanyId(): ?int
    {
        $user = $this->user();
        if (! $user) {
            return null;
        }

        $allowed = $user->accessibleCompanyIds();
        $sessionId = session('active_company_id');

        if ($allowed === null) {
            return $sessionId ? (int) $sessionId : null;
        }

        if (empty($allowed)) {
            return -1; // No company access
        }

        if ($sessionId && in_array((int) $sessionId, $allowed, true)) {
            return (int) $sessionId;
        }

        return (int) $allowed[0];
    }

    public function activeCompany(): ?Company
    {
        $id = $this->activeCompanyId();
        if (! $id || $id < 1) {
            return null;
        }

        return Company::find($id);
    }

    public function accessibleCompanies(): Collection
    {
        $allowed = $this->allowedCompanyIds();
        $query = Company::orderBy('id');

        if ($allowed !== null) {
            if (empty($allowed)) {
                return collect();
            }
            $query->whereIn('id', $allowed);
        }

        return $query->get();
    }

    /**
     * Returns the exact array of company IDs to filter queries by, or null if truly all companies.
     */
    public function effectiveCompanyIds(): ?array
    {
        $active = $this->activeCompanyId();
        if ($active !== null) {
            return [$active];
        }

        return $this->allowedCompanyIds();
    }

    /**
     * Applies tenant company_id scoping to any Eloquent query builder.
     */
    public function scopeQuery(Builder $query, string $column = 'company_id', bool $includeNull = false): Builder
    {
        $ids = $this->effectiveCompanyIds();
        if ($ids === null) {
            return $query;
        }

        if ($includeNull) {
            return $query->where(function (Builder $q) use ($column, $ids) {
                $q->whereIn($column, $ids)->orWhereNull($column);
            });
        }

        return $query->whereIn($column, $ids);
    }

    /**
     * Enforce server-side that current user may access the given company ID.
     */
    public function authorizeCompany(?int $companyId): void
    {
        if ($companyId === null) {
            return;
        }

        $user = $this->user();
        if (! $user || ! $user->canAccessCompany($companyId)) {
            abort(403, 'You do not have permission to access records for this company.');
        }
    }

    /**
     * Enforce server-side that current user has a required permission.
     */
    public function authorizePermission(string $permission, ?int $companyId = null): void
    {
        $user = $this->user();
        if (! $user || ! $user->hasPermission($permission, $companyId)) {
            abort(403, 'Insufficient permissions for this action.');
        }
    }
}
