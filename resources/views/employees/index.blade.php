@extends('layouts.app')

@section('title', 'Staff Directory')
@section('page_title', 'Central Staff Directory')
@section('breadcrumbs')
    <span>Employees</span>
@endsection

@section('content')
<div class="th-between th-mb-3">
    <div>
        <h2 style="font-size:18px;font-weight:700;">Staff Directory ({{ $people->total() }} Central Profiles)</h2>
        <div class="th-text-muted">Single central personal record per employee with independent company employment assignments. Full dates of birth are omitted from directories per NDPA data minimisation.</div>
    </div>
    <div class="th-row">
        <a href="{{ route('employees.export') }}" class="th-btn th-btn-secondary">
            <i data-lucide="download"></i> Export CSV
        </a>
        @perm('employees.manage')
            <button type="button" class="th-btn th-btn-secondary" data-modal-open="modal-bulk-import">
                <i data-lucide="upload"></i> Bulk Import
            </button>
            <a href="{{ route('employees.create') }}" class="th-btn th-btn-primary">
                <i data-lucide="user-plus"></i> Add Staff
            </a>
        @endperm
    </div>
</div>

<!-- Search & Multi-Criteria Filter Bar -->
<div class="th-card th-mb-3">
    <div class="th-card-body">
        <form method="GET" action="{{ route('employees.index') }}">
            <div class="th-form-grid-3" style="gap:12px;">
                <div class="th-field">
                    <label class="th-label">Search Staff</label>
                    <input type="text" name="search" value="{{ request('search') }}" class="th-input" placeholder="Name, Staff ID, Ref, Email, or Phone...">
                </div>
                <div class="th-field">
                    <label class="th-label">Company</label>
                    <select name="company_id" class="th-select">
                        <option value="">All Accessible Companies</option>
                        @foreach($companies as $co)
                            <option value="{{ $co->id }}" {{ (string)request('company_id') === (string)$co->id ? 'selected' : '' }}>{{ $co->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="th-field">
                    <label class="th-label">Department</label>
                    <select name="department_id" class="th-select">
                        <option value="">All Departments</option>
                        @foreach($departments as $d)
                            <option value="{{ $d->id }}" {{ (string)request('department_id') === (string)$d->id ? 'selected' : '' }}>{{ $d->company?->code }} — {{ $d->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="th-field">
                    <label class="th-label">Employment Status</label>
                    <select name="employment_status" class="th-select">
                        <option value="">All Statuses</option>
                        @foreach(['active', 'probation', 'on_leave', 'suspended', 'exited'] as $st)
                            <option value="{{ $st }}" {{ request('employment_status') === $st ? 'selected' : '' }}>{{ ucfirst(str_replace('_', ' ', $st)) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="th-field">
                    <label class="th-label">Employment Type</label>
                    <select name="employment_type" class="th-select">
                        <option value="">All Types</option>
                        @foreach(['full_time', 'part_time', 'contract', 'intern'] as $tp)
                            <option value="{{ $tp }}" {{ request('employment_type') === $tp ? 'selected' : '' }}>{{ ucfirst(str_replace('_', ' ', $tp)) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="th-field">
                    <label class="th-label">Location / Hired Since</label>
                    <div style="display:flex;gap:8px;">
                        <input type="text" name="location" value="{{ request('location') }}" class="th-input" placeholder="Location">
                        <input type="date" name="hired_from" value="{{ request('hired_from') }}" class="th-input" title="Date of employment from">
                    </div>
                </div>
            </div>
            <div class="th-row th-mt-2" style="justify-content:flex-end;">
                <a href="{{ route('employees.index') }}" class="th-btn th-btn-ghost th-btn-sm">Reset Filters</a>
                <button type="submit" class="th-btn th-btn-navy th-btn-sm"><i data-lucide="filter"></i> Apply Filters</button>
            </div>
        </form>
    </div>
</div>

<!-- Staff Table -->
<div class="th-card">
    <div class="th-table-wrap">
        <table class="th-table">
            <thead>
                <tr>
                    <th>Employee</th>
                    <th>Staff ID / Ref</th>
                    <th>Company Assignment(s)</th>
                    <th>Department &amp; Job Title</th>
                    <th>Status</th>
                    <th>Contact</th>
                    <th>Portal Account</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($people as $person)
                    @php $primary = $person->employments->sortByDesc('is_primary')->first(); @endphp
                    <tr>
                        <td>
                            <div class="th-row">
                                @if($person->photoUrl())
                                    <img src="{{ $person->photoUrl() }}" alt="{{ $person->full_name }}" class="th-avatar">
                                @else
                                    <div class="th-avatar">{{ $person->initials }}</div>
                                @endif
                                <div>
                                    <a href="{{ route('employees.show', $person->id) }}" style="font-weight:700;color:var(--navy-900);">{{ $person->full_name }}</a>
                                    <div class="th-text-muted" style="font-size:11.5px;">
                                        @if($person->preferred_name) "{{ $person->preferred_name }}" · @endif
                                        Birthday: {{ $person->birthday_month_day ?? '—' }}
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td class="tabular">
                            <div><code>{{ $primary?->staff_id ?? '—' }}</code></div>
                            <div class="th-text-muted" style="font-size:11px;">{{ $person->staff_reference }}</div>
                        </td>
                        <td>
                            <div style="display:flex;flex-direction:column;gap:4px;">
                                @foreach($person->employments as $emp)
                                    <span class="th-badge th-badge-neutral" style="border-left:3px solid {{ $emp->company?->primary_color ?? '#1E4E8C' }};">
                                        {{ $emp->company?->short_name }} @if(!$emp->is_primary) <small>(2nd)</small> @endif
                                    </span>
                                @endforeach
                            </div>
                        </td>
                        <td>
                            <div style="font-weight:600;">{{ $primary?->job_title ?? '—' }}</div>
                            <div class="th-text-muted" style="font-size:11.5px;">{{ $primary?->department?->name ?? 'Unassigned' }}</div>
                        </td>
                        <td>
                            @php
                                $st = $primary?->employment_status ?? 'active';
                                $stCls = match($st) {
                                    'active' => 'th-badge-success',
                                    'probation', 'on_leave' => 'th-badge-warning',
                                    'exited', 'suspended' => 'th-badge-danger',
                                    default => 'th-badge-neutral',
                                };
                            @endphp
                            <span class="th-badge {{ $stCls }}">{{ ucfirst(str_replace('_', ' ', $st)) }}</span>
                        </td>
                        <td style="font-size:12.5px;">
                            <div>{{ $person->work_email ?? '—' }}</div>
                            <div class="th-text-muted tabular">{{ $person->phone_primary ?? '—' }}</div>
                        </td>
                        <td>
                            @if($person->user)
                                <span class="th-badge {{ $person->user->status === 'active' ? 'th-badge-info' : 'th-badge-neutral' }}">
                                    {{ ucfirst($person->user->status) }} Login
                                </span>
                            @else
                                <span class="th-badge th-badge-neutral">Comms Only</span>
                            @endif
                        </td>
                        <td>
                            <div class="th-row" style="gap:6px;">
                                <a href="{{ route('employees.show', $person->id) }}" class="th-btn th-btn-secondary th-btn-sm">View</a>
                                @perm('employees.manage')
                                    <a href="{{ route('employees.edit', $person->id) }}" class="th-btn th-btn-ghost th-btn-sm">Edit</a>
                                @endperm
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="th-empty">No employees match your current filter criteria.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div style="padding:12px 20px;border-top:1px solid var(--border-subtle);">
        {{ $people->links() }}
    </div>
</div>

<!-- Bulk Import Modal -->
@perm('employees.manage')
<div class="th-modal-backdrop" id="modal-bulk-import">
    <div class="th-modal">
        <div class="th-modal-header">
            <h3 class="th-card-title">Bulk Import Employees (CSV)</h3>
            <button type="button" class="th-btn th-btn-ghost th-btn-sm" data-modal-close>&times;</button>
        </div>
        <div class="th-modal-body">
            <p class="th-text-muted" style="margin-top:0;">Upload a CSV file with columns: <code>first_name, last_name, staff_id, email, phone, department, job_title, start_date</code>.</p>
            <form method="POST" action="{{ route('employees.import') }}" enctype="multipart/form-data" class="th-stack">
                @csrf
                <div class="th-field">
                    <label class="th-label">Target Company *</label>
                    <select name="company_id" class="th-select" required>
                        @foreach($companies as $co)
                            <option value="{{ $co->id }}">{{ $co->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="th-field">
                    <label class="th-label">CSV File *</label>
                    <input type="file" name="csv_file" class="th-input" accept=".csv,.txt" required>
                </div>
                <div class="th-row" style="justify-content:flex-end;">
                    <button type="button" class="th-btn th-btn-secondary" data-modal-close>Cancel</button>
                    <button type="submit" class="th-btn th-btn-primary">Import Staff</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endperm
@endsection
