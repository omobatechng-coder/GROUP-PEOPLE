<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Person;
use App\Models\Role;
use App\Models\User;
use App\Models\UserRoleAssignment;
use App\Services\AuditService;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class UserAccessController extends Controller
{
    public const ALL_PERMISSIONS = [
        'dashboard.view' => 'View Dashboard',
        'companies.view' => 'View Companies',
        'companies.manage' => 'Create & Configure Companies',
        'employees.view' => 'View Staff Directory',
        'employees.manage' => 'Register, Edit & Transfer Staff',
        'employees.view_sensitive' => 'View Sensitive PII (Full DOB, NIN, NITF)',
        'celebrations.view' => 'View Birthday & Celebration Centre',
        'celebrations.manage' => 'Draft & Edit Celebrations',
        'celebrations.approve' => 'Approve & Dispatch Birthday Messages',
        'communications.view' => 'View Communications & Acknowledgements',
        'communications.manage' => 'Compose Announcements',
        'communications.approve' => 'Approve & Send Announcements',
        'hr.onboarding' => 'Manage Onboarding',
        'hr.offboarding' => 'Manage Offboarding & Retention',
        'hr.documents' => 'Manage Private Staff Documents',
        'hr.leave' => 'View & Submit Leave Requests',
        'hr.leave.approve' => 'Approve / Reject Leave Requests',
        'hr.training' => 'Manage Training & Certificates',
        'hr.performance' => 'Manage Performance Appraisals',
        'hr.recognition' => 'Manage Employee Recognition',
        'hr.feedback' => 'View General Employee Feedback',
        'hr.feedback.confidential' => 'Review Confidential / Anonymous Feedback',
        'calendar.view' => 'View Calendar',
        'calendar.manage' => 'Create Calendar Events',
        'reports.view' => 'View Analytics & Reports',
        'reports.export' => 'Export Reports (PDF / Excel / CSV)',
        'users.manage' => 'Manage Users, Invitations & RBAC Roles',
        'settings.manage' => 'Manage System Settings',
        'integrations.manage' => 'Configure WhatsApp & Email Integrations',
        'compliance.view' => 'View NDPA Compliance & Retention',
        'compliance.manage' => 'Process DSR & Breach Incidents',
        'audit.view' => 'View Security Audit Logs',
        'backups.manage' => 'Run & Download Database Backups',
    ];

    public function index(TenantContext $tenant): View
    {
        $tenant->authorizePermission('users.manage');

        $users = User::with(['person', 'roleAssignments.role', 'roleAssignments.company', 'roleAssignments.department'])
            ->orderBy('name')
            ->get();

        $roles = Role::withCount('assignments')->orderBy('id')->get();
        $companies = $tenant->accessibleCompanies();
        $departments = Department::with('company')->orderBy('company_id')->orderBy('name')->get();

        // Employees who do NOT yet have a portal account (demonstrating selective login provisioning)
        $unprovisionedStaff = Person::with('primaryEmployment.company')
            ->doesntHave('user')
            ->where('is_anonymized', false)
            ->orderBy('first_name')
            ->get();

        $allPermissions = self::ALL_PERMISSIONS;

        return view('users.index', compact('users', 'roles', 'companies', 'departments', 'unprovisionedStaff', 'allPermissions'));
    }

    public function invite(Request $request, TenantContext $tenant): RedirectResponse
    {
        $tenant->authorizePermission('users.manage');

        $data = $request->validate([
            'person_id' => ['nullable', 'exists:people,id'],
            'name' => ['required', 'string', 'max:140'],
            'email' => ['required', 'email', 'unique:users,email'],
            'role_id' => ['required', 'exists:roles,id'],
            'company_id' => ['nullable', 'exists:companies,id'],
            'department_id' => ['nullable', 'exists:departments,id'],
            'custom_permissions' => ['nullable', 'array'],
        ]);

        $companyId = ! empty($data['company_id']) ? (int) $data['company_id'] : null;
        $deptId = ! empty($data['department_id']) ? (int) $data['department_id'] : null;

        $token = Str::random(48);
        $user = User::create([
            'person_id' => ! empty($data['person_id']) ? (int) $data['person_id'] : null,
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make(Str::random(24)),
            'status' => 'invited',
            'invitation_token' => $token,
            'invitation_expires_at' => now()->addDays(7),
        ]);

        UserRoleAssignment::create([
            'user_id' => $user->id,
            'role_id' => $data['role_id'],
            'company_id' => $companyId,
            'department_id' => $deptId,
            'custom_permissions' => $data['custom_permissions'] ?? [],
        ]);

        $inviteUrl = route('invitations.show', $token);
        AuditService::log('user.invited', "Invited portal user {$user->email} with role #{$data['role_id']}", $user, $companyId);

        return back()->with('success', "Invitation created for {$user->email}. Activation link: {$inviteUrl}");
    }

    public function updateAssignment(Request $request, User $user, TenantContext $tenant): RedirectResponse
    {
        $tenant->authorizePermission('users.manage');

        $data = $request->validate([
            'role_id' => ['required', 'exists:roles,id'],
            'company_id' => ['nullable', 'exists:companies,id'],
            'department_id' => ['nullable', 'exists:departments,id'],
            'status' => ['required', 'in:active,invited,suspended,deactivated'],
            'custom_permissions' => ['nullable', 'array'],
        ]);

        $companyId = ! empty($data['company_id']) ? (int) $data['company_id'] : null;
        $deptId = ! empty($data['department_id']) ? (int) $data['department_id'] : null;

        $user->update(['status' => $data['status']]);

        $user->roleAssignments()->delete();
        UserRoleAssignment::create([
            'user_id' => $user->id,
            'role_id' => $data['role_id'],
            'company_id' => $companyId,
            'department_id' => $deptId,
            'custom_permissions' => $data['custom_permissions'] ?? [],
        ]);

        AuditService::log('user.role_updated', "Updated role assignment & status ({$data['status']}) for {$user->email}", $user, $companyId);

        return back()->with('success', "Access permissions updated for {$user->name}.");
    }

    public function updateRolePermissions(Request $request, Role $role, TenantContext $tenant): RedirectResponse
    {
        $tenant->authorizePermission('users.manage');

        if ($role->slug === 'group_super_admin') {
            return back()->withErrors(['role' => 'Group Super Administrator retains wildcard (*) permissions for recovery safety.']);
        }

        $perms = array_values(array_intersect(
            (array) $request->input('permissions', []),
            array_keys(self::ALL_PERMISSIONS)
        ));

        $role->update([
            'permissions' => $perms,
            'requires_mfa' => $request->boolean('requires_mfa'),
        ]);

        AuditService::log('role.permissions_updated', "Updated permission matrix for role {$role->name} (".count($perms).' permissions)', $role);

        return back()->with('success', "Updated permissions for {$role->name}.");
    }
}
