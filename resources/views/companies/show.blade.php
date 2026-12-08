@extends('layouts.app')

@section('title', $company->name)
@section('page_title', $company->name)
@section('breadcrumbs')
    <a href="{{ route('companies.index') }}">Companies</a> <span>/</span> <span>{{ $company->short_name }}</span>
@endsection

@section('content')
<div class="th-company-card th-mb-3">
    <div class="th-company-band" style="background:{{ $company->primary_color }};height:6px;"></div>
    <div class="th-card-body th-between">
        <div class="th-row" style="gap:16px;">
            <img src="{{ $company->logoUrl() }}" alt="{{ $company->name }}" style="width:60px;height:60px;border-radius:10px;">
            <div>
                <h2 style="font-size:20px;font-weight:700;color:var(--navy-900);">{{ $company->name }}</h2>
                <div class="th-text-muted">{{ $company->legal_name }} · {{ $company->registration_number ?? 'No Reg #' }}</div>
                <div class="th-row th-mt-1">
                    <span class="th-badge th-badge-neutral">{{ $company->code }}</span>
                    <span class="th-badge th-badge-success">{{ ucfirst($company->status) }}</span>
                    <span class="th-text-muted">{{ $company->address }}</span>
                </div>
            </div>
        </div>
        <div class="th-row">
            @perm('companies.manage')
                <a href="{{ route('companies.edit', $company->id) }}" class="th-btn th-btn-secondary">Edit Branding &amp; Settings</a>
            @endperm
            @perm('employees.manage')
                <a href="{{ route('employees.create') }}" class="th-btn th-btn-primary">Register Staff</a>
            @endperm
        </div>
    </div>
</div>

<div class="th-grid th-grid-sidebar th-mb-3">
    <!-- Departments -->
    <div class="th-card">
        <div class="th-card-header">
            <div>
                <h3 class="th-card-title">Departments ({{ $departments->count() }})</h3>
                <div class="th-card-subtitle">Company-scoped organisational units for {{ $company->short_name }}.</div>
            </div>
            @perm('companies.manage')
                <button type="button" class="th-btn th-btn-primary th-btn-sm" data-modal-open="modal-add-dept">
                    <i data-lucide="plus"></i> Add Department
                </button>
            @endperm
        </div>
        <div class="th-table-wrap">
            <table class="th-table">
                <thead>
                    <tr>
                        <th>Department</th>
                        <th>Code</th>
                        <th>Head</th>
                        <th>Location</th>
                        <th>Active Staff</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($departments as $dept)
                        <tr>
                            <td style="font-weight:600;">{{ $dept->name }}</td>
                            <td><code>{{ $dept->code }}</code></td>
                            <td>{{ $dept->head_name ?? '—' }}</td>
                            <td>{{ $dept->location ?? '—' }}</td>
                            <td class="tabular"><strong>{{ $dept->staff_count }}</strong></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- Company Identity & Birthdays -->
    <div class="th-stack">
        <div class="th-card">
            <div class="th-card-header"><h3 class="th-card-title">Communication &amp; Brand Profile</h3></div>
            <div class="th-card-body th-stack" style="gap:8px;font-size:13px;">
                <div class="th-between"><span class="th-text-muted">Company Admin</span><strong>{{ $company->admin_name ?? '—' }}</strong></div>
                <div class="th-between"><span class="th-text-muted">Sender Name</span><strong>{{ $company->communication_sender_name ?? $company->name }}</strong></div>
                <div class="th-between"><span class="th-text-muted">Sender Email</span><strong>{{ $company->communication_sender_email ?? $company->email }}</strong></div>
                <div class="th-between"><span class="th-text-muted">Telephone</span><strong>{{ $company->phone ?? '—' }}</strong></div>
                <div class="th-between">
                    <span class="th-text-muted">Brand Palette</span>
                    <span class="th-row" style="gap:6px;">
                        <span style="padding:2px 8px;border-radius:4px;background:{{ $company->primary_color }};color:#FFF;font-size:11px;">{{ $company->primary_color }}</span>
                        <span style="padding:2px 8px;border-radius:4px;background:{{ $company->secondary_color }};color:#FFF;font-size:11px;">{{ $company->secondary_color }}</span>
                    </span>
                </div>
            </div>
        </div>

        <div class="th-card">
            <div class="th-card-header"><h3 class="th-card-title">Upcoming Birthdays</h3></div>
            <div class="th-card-body th-stack" style="gap:10px;">
                @forelse($upcomingBirthdays as $cel)
                    <div class="th-between">
                        <div>
                            <strong>{{ $cel->person?->full_name }}</strong>
                            <div class="th-text-muted" style="font-size:11.5px;">{{ $cel->celebration_date->format('d M Y') }}</div>
                        </div>
                        <span class="th-badge {{ $cel->approval_status === 'approved' ? 'th-badge-success' : 'th-badge-warning' }}">
                            {{ ucfirst(str_replace('_', ' ', $cel->approval_status)) }}
                        </span>
                    </div>
                @empty
                    <div class="th-text-muted">No upcoming birthdays in the next 45 days.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>

<!-- Company Staff Roster -->
<div class="th-card">
    <div class="th-card-header">
        <div>
            <h3 class="th-card-title">Assigned Staff Roster ({{ $employments->count() }})</h3>
            <div class="th-card-subtitle">Includes both primary employees and cross-company staff assigned to {{ $company->short_name }}.</div>
        </div>
    </div>
    <div class="th-table-wrap">
        <table class="th-table">
            <thead>
                <tr>
                    <th>Staff ID</th>
                    <th>Employee</th>
                    <th>Department</th>
                    <th>Job Title</th>
                    <th>Type</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                @foreach($employments as $emp)
                    <tr>
                        <td><code>{{ $emp->staff_id }}</code></td>
                        <td>
                            <a href="{{ route('employees.show', $emp->person_id) }}" style="font-weight:600;">{{ $emp->person?->full_name }}</a>
                            @if(!$emp->is_primary)
                                <span class="th-badge th-badge-info" style="font-size:10px;margin-left:4px;">Multi-Company</span>
                            @endif
                        </td>
                        <td>{{ $emp->department?->name ?? '—' }}</td>
                        <td>{{ $emp->job_title }}</td>
                        <td>{{ ucfirst(str_replace('_', ' ', $emp->employment_type)) }}</td>
                        <td>
                            <span class="th-badge {{ $emp->employment_status === 'active' ? 'th-badge-success' : ($emp->employment_status === 'exited' ? 'th-badge-danger' : 'th-badge-warning') }}">
                                {{ ucfirst(str_replace('_', ' ', $emp->employment_status)) }}
                            </span>
                        </td>
                        <td><a href="{{ route('employees.show', $emp->person_id) }}" class="th-btn th-btn-secondary th-btn-sm">Profile</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<!-- Add Department Modal -->
<div class="th-modal-backdrop" id="modal-add-dept">
    <div class="th-modal">
        <div class="th-modal-header">
            <h3 class="th-card-title">Add Department to {{ $company->short_name }}</h3>
            <button type="button" class="th-btn th-btn-ghost th-btn-sm" data-modal-close>&times;</button>
        </div>
        <div class="th-modal-body">
            <form method="POST" action="{{ route('companies.departments.store', $company->id) }}" class="th-stack">
                @csrf
                <div class="th-field">
                    <label class="th-label">Department Name *</label>
                    <input type="text" name="name" class="th-input" required placeholder="e.g. Internal Audit">
                </div>
                <div class="th-form-grid">
                    <div class="th-field">
                        <label class="th-label">Department Code</label>
                        <input type="text" name="code" class="th-input" placeholder="{{ $company->code }}-AUD">
                    </div>
                    <div class="th-field">
                        <label class="th-label">Department Head</label>
                        <input type="text" name="head_name" class="th-input">
                    </div>
                </div>
                <div class="th-field">
                    <label class="th-label">Work Location</label>
                    <input type="text" name="location" class="th-input" placeholder="e.g. Victoria Island HQ">
                </div>
                <div class="th-row" style="justify-content:flex-end;">
                    <button type="button" class="th-btn th-btn-secondary" data-modal-close>Cancel</button>
                    <button type="submit" class="th-btn th-btn-primary">Create Department</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
