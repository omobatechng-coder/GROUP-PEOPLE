@extends('layouts.app')

@section('title', 'Users & Access Control')
@section('page_title', 'User Management & RBAC Permissions')
@section('breadcrumbs')
    <span>Administration</span> <span>/</span> <span>Users &amp; Access Control</span>
@endsection

@section('content')
<div class="th-between th-mb-3">
    <div>
        <h2 style="font-size:18px;font-weight:700;">Portal Accounts, Invitations &amp; 9-Role Permission Matrix</h2>
        <div class="th-text-muted">Only selected employees receive login credentials. {{ $unprovisionedStaff->count() }} staff remain managed centrally without logins and receive authorised WhatsApp/Email communications.</div>
    </div>
    <button type="button" class="th-btn th-btn-primary" data-modal-open="modal-invite-user">
        <i data-lucide="mail-plus"></i> Invite Portal User
    </button>
</div>

<!-- Active Portal Accounts -->
<div class="th-card th-mb-3">
    <div class="th-card-header"><h3 class="th-card-title">Provisioned Portal Users ({{ $users->count() }})</h3></div>
    <div class="th-table-wrap">
        <table class="th-table">
            <thead>
                <tr>
                    <th>User &amp; Email</th>
                    <th>Assigned Role</th>
                    <th>Company / Dept Scope</th>
                    <th>MFA</th>
                    <th>Status</th>
                    <th>Update Scope &amp; Role</th>
                </tr>
            </thead>
            <tbody>
                @foreach($users as $u)
                    @php $asgn = $u->roleAssignments->first(); @endphp
                    <tr>
                        <td>
                            <strong>{{ $u->name }}</strong>
                            <div class="th-text-muted">{{ $u->email }}</div>
                        </td>
                        <td><span class="th-badge th-badge-info">{{ $asgn?->role?->name ?? 'Unassigned' }}</span></td>
                        <td style="font-size:12.5px;">
                            <strong>{{ $asgn?->company?->short_name ?? 'All Group Companies' }}</strong>
                            @if($asgn?->department)
                                <div class="th-text-muted">Dept: {{ $asgn->department->name }}</div>
                            @endif
                        </td>
                        <td><span class="th-badge {{ $u->mfa_enabled ? 'th-badge-success' : 'th-badge-neutral' }}">{{ $u->mfa_enabled ? 'TOTP On' : 'Off' }}</span></td>
                        <td>
                            <span class="th-badge {{ $u->status === 'active' ? 'th-badge-success' : ($u->status === 'invited' ? 'th-badge-warning' : 'th-badge-danger') }}">
                                {{ ucfirst($u->status) }}
                            </span>
                        </td>
                        <td>
                            <form method="POST" action="{{ route('users.assignment.update', $u->id) }}" class="th-row" style="gap:6px;">
                                @csrf @method('PUT')
                                <select name="role_id" class="th-select" style="height:32px;min-height:32px;padding:3px 6px;max-width:170px;">
                                    @foreach($roles as $r)
                                        <option value="{{ $r->id }}" {{ $asgn?->role_id === $r->id ? 'selected' : '' }}>{{ $r->name }}</option>
                                    @endforeach
                                </select>
                                <select name="company_id" class="th-select" style="height:32px;min-height:32px;padding:3px 6px;max-width:140px;">
                                    <option value="">Group Scope</option>
                                    @foreach($companies as $c)
                                        <option value="{{ $c->id }}" {{ $asgn?->company_id === $c->id ? 'selected' : '' }}>{{ $c->short_name }}</option>
                                    @endforeach
                                </select>
                                <select name="status" class="th-select" style="height:32px;min-height:32px;padding:3px 6px;max-width:110px;">
                                    @foreach(['active','invited','suspended','deactivated'] as $st)
                                        <option value="{{ $st }}" {{ $u->status === $st ? 'selected' : '' }}>{{ ucfirst($st) }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="th-btn th-btn-navy th-btn-sm">Save</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<!-- 9-Role Permissions Management Screen -->
<div class="th-card">
    <div class="th-card-header">
        <div>
            <h3 class="th-card-title">Roles &amp; Granular Permissions Management ({{ $roles->count() }} Enterprise Roles)</h3>
            <div class="th-card-subtitle">Expand any role to inspect or update server-enforced permissions and MFA requirements.</div>
        </div>
    </div>
    <div class="th-card-body th-stack">
        @foreach($roles as $role)
            <details style="border:1px solid var(--border-subtle);border-radius:8px;padding:12px 16px;">
                <summary style="cursor:pointer;display:flex;align-items:center;justify-content:space-between;gap:12px;font-weight:700;">
                    <span>
                        {{ $role->name }}
                        <span class="th-badge th-badge-neutral" style="margin-left:8px;">Scope: {{ ucfirst($role->scope_level) }}</span>
                        @if($role->requires_mfa)<span class="th-badge th-badge-warning" style="margin-left:4px;">MFA Recommended</span>@endif
                    </span>
                    <span class="th-text-muted">{{ $role->assignments_count }} user(s)</span>
                </summary>
                <p class="th-text-muted" style="margin:8px 0 12px;">{{ $role->description }}</p>

                <form method="POST" action="{{ route('roles.permissions.update', $role->id) }}">
                    @csrf @method('PUT')
                    @php $rPerms = $role->permissions ?? []; $isWildcard = in_array('*', $rPerms, true); @endphp
                    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:8px;margin-bottom:14px;">
                        @foreach($allPermissions as $pKey => $pLabel)
                            <label style="display:flex;align-items:center;gap:7px;font-size:12.5px;padding:6px 8px;background:var(--bg-subtle);border-radius:6px;">
                                <input type="checkbox" name="permissions[]" value="{{ $pKey }}" {{ $isWildcard || in_array($pKey, $rPerms, true) ? 'checked' : '' }} {{ $isWildcard ? 'disabled' : '' }}>
                                <span>{{ $pLabel }}</span>
                            </label>
                        @endforeach
                    </div>
                    @if(!$isWildcard)
                        <div class="th-between">
                            <label style="display:flex;align-items:center;gap:6px;font-size:12.5px;font-weight:600;">
                                <input type="checkbox" name="requires_mfa" value="1" {{ $role->requires_mfa ? 'checked' : '' }}> Require MFA for this role
                            </label>
                            <button type="submit" class="th-btn th-btn-primary th-btn-sm">Save Role Permissions</button>
                        </div>
                    @else
                        <div class="th-text-muted">Group Super Administrator holds full wildcard (<code>*</code>) permissions across TEAMHUB.</div>
                    @endif
                </form>
            </details>
        @endforeach
    </div>
</div>

<!-- Modal: Invite Portal User -->
<div class="th-modal-backdrop" id="modal-invite-user">
    <div class="th-modal">
        <div class="th-modal-header"><h3 class="th-card-title">Invite Selected Employee to Portal</h3><button type="button" class="th-btn th-btn-ghost th-btn-sm" data-modal-close>&times;</button></div>
        <div class="th-modal-body">
            <form method="POST" action="{{ route('users.invite') }}" class="th-stack">
                @csrf
                <div class="th-field">
                    <label class="th-label">Link Existing Staff Profile (Optional)</label>
                    <select name="person_id" class="th-select" onchange="const o=this.selectedOptions[0]; if(o.dataset.name){document.getElementById('inv-name').value=o.dataset.name; document.getElementById('inv-email').value=o.dataset.email||'';}">
                        <option value="">External / Dedicated Admin Account</option>
                        @foreach($unprovisionedStaff as $p)
                            <option value="{{ $p->id }}" data-name="{{ $p->full_name }}" data-email="{{ $p->work_email }}">
                                {{ $p->full_name }} ({{ $p->primaryEmployment?->company?->short_name ?? 'Staff' }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="th-form-grid">
                    <div class="th-field"><label class="th-label">Full Name *</label><input type="text" name="name" id="inv-name" class="th-input" required></div>
                    <div class="th-field"><label class="th-label">Login Email *</label><input type="email" name="email" id="inv-email" class="th-input" required></div>
                    <div class="th-field">
                        <label class="th-label">Role *</label>
                        <select name="role_id" class="th-select" required>@foreach($roles as $r)<option value="{{ $r->id }}">{{ $r->name }}</option>@endforeach</select>
                    </div>
                    <div class="th-field">
                        <label class="th-label">Company Scope (blank for Group roles)</label>
                        <select name="company_id" class="th-select">
                            <option value="">All Companies (Group Scope)</option>
                            @foreach($companies as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="th-field th-field-full">
                        <label class="th-label">Department Scope (for Department Managers)</label>
                        <select name="department_id" class="th-select">
                            <option value="">All Company Departments</option>
                            @foreach($departments as $d)<option value="{{ $d->id }}">{{ $d->company?->code }} — {{ $d->name }}</option>@endforeach
                        </select>
                    </div>
                </div>
                <div class="th-row" style="justify-content:flex-end;"><button type="submit" class="th-btn th-btn-primary">Generate Invitation Link</button></div>
            </form>
        </div>
    </div>
</div>
@endsection
