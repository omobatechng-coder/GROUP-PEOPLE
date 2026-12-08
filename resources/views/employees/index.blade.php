@extends('layouts.app')

@section('title', 'Staff')
@section('page_title', 'Staff Directory')
@section('breadcrumbs')
    <span>Staff</span>
@endsection

@section('content')
<div class="th-between th-mb-3">
    <div>
        <h2 style="font-size:18px;font-weight:700;">Staff ({{ $people->total() }})</h2>
        <div class="th-text-muted">Central employee records across Sol-Taylor Investments Limited, Meat Connoisseur Nigeria, and WARE LOG CO LTD.</div>
    </div>
    <div class="th-row">
        @if($people->total() > 0)
            <a href="{{ route('employees.export') }}" class="th-btn th-btn-secondary">
                <i data-lucide="download"></i> Export CSV
            </a>
        @endif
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

<!-- Simple Search & Filter Bar -->
<div class="th-card th-mb-3">
    <div class="th-card-body">
        <form method="GET" action="{{ route('employees.index') }}">
            <div class="th-form-grid-3" style="gap:12px;">
                <div class="th-field">
                    <label class="th-label">Search by Name or Phone</label>
                    <input type="text" name="search" value="{{ request('search') }}" class="th-input" placeholder="Search staff name, Staff ID, phone, or email...">
                </div>
                <div class="th-field">
                    <label class="th-label">Company</label>
                    <select name="company_id" class="th-select">
                        <option value="">All Companies</option>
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
            </div>
            <div class="th-between th-mt-2">
                <div class="th-row" style="gap:8px;">
                    <select name="employment_status" class="th-select" style="width:auto;min-height:34px;height:34px;padding:4px 10px;">
                        <option value="">All Employment Statuses</option>
                        @foreach(['active', 'probation', 'on_leave', 'suspended', 'exited'] as $st)
                            <option value="{{ $st }}" {{ request('employment_status') === $st ? 'selected' : '' }}>{{ ucfirst(str_replace('_', ' ', $st)) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="th-row" style="gap:8px;">
                    <a href="{{ route('employees.index') }}" class="th-btn th-btn-ghost th-btn-sm">Reset</a>
                    <button type="submit" class="th-btn th-btn-navy th-btn-sm"><i data-lucide="filter"></i> Filter</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Staff Table / Professional Empty State -->
<div class="th-card">
    @if($people->isEmpty())
        <div class="th-empty" style="padding:56px 24px;">
            <div style="width:48px;height:48px;border-radius:50%;background:var(--brand-blue-soft);color:var(--brand-blue);display:inline-flex;align-items:center;justify-content:center;margin-bottom:14px;">
                <i data-lucide="users" style="width:22px;height:22px;"></i>
            </div>
            <h3 style="font-size:17px;font-weight:700;color:var(--navy-900);margin-bottom:6px;">
                @if(request()->anyFilled(['search', 'company_id', 'department_id', 'employment_status']))
                    No matching staff records found.
                @else
                    No staff records yet. Add your first employee to get started.
                @endif
            </h3>
            <p class="th-text-muted" style="max-width:440px;margin:0 auto 18px;">
                Every staff member you add is saved directly to the database and immediately available across the directory, overview, and WhatsApp / SMS messaging.
            </p>
            @perm('employees.manage')
                <a href="{{ route('employees.create') }}" class="th-btn th-btn-primary">
                    <i data-lucide="user-plus"></i> Add First Employee
                </a>
            @endperm
        </div>
    @else
        <div class="th-table-wrap">
            <table class="th-table">
                <thead>
                    <tr>
                        <th>Staff Member</th>
                        <th>Company</th>
                        <th>Department &amp; Job Title</th>
                        <th>Contact (Phone / WhatsApp / SMS)</th>
                        <th>Status</th>
                        <th style="text-align:right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($people as $person)
                        @php $primary = $person->employments->sortByDesc('is_primary')->first(); @endphp
                        <tr>
                            <td>
                                <div class="th-row" style="flex-wrap:nowrap;">
                                    @if($person->photoUrl())
                                        <img src="{{ $person->photoUrl() }}" alt="{{ $person->full_name }}" class="th-avatar">
                                    @else
                                        <div class="th-avatar">{{ $person->initials }}</div>
                                    @endif
                                    <div>
                                        <a href="{{ route('employees.show', $person->id) }}" style="font-weight:700;color:var(--navy-900);">{{ $person->full_name }}</a>
                                        <div class="th-text-muted" style="font-size:11.5px;"><code>{{ $primary?->staff_id ?? $person->staff_reference }}</code></div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div style="display:flex;flex-direction:column;gap:4px;">
                                    @foreach($person->employments as $emp)
                                        <span class="th-badge th-badge-neutral" style="border-left:3px solid {{ $emp->company?->primary_color ?? '#1E4E8C' }};">
                                            {{ $emp->company?->code }} · {{ $emp->company?->name }}
                                        </span>
                                    @endforeach
                                </div>
                            </td>
                            <td>
                                <div style="font-weight:600;">{{ $primary?->job_title ?? '—' }}</div>
                                <div class="th-text-muted" style="font-size:11.5px;">{{ $primary?->department?->name ?? 'General' }}</div>
                            </td>
                            <td style="font-size:12.5px;" class="tabular">
                                <div>{{ $person->phone_primary ?? '—' }}</div>
                                <div class="th-text-muted" style="font-size:11.5px;">{{ $person->work_email ?? 'No email' }}</div>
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
                            <td style="text-align:right;">
                                <div class="th-row" style="gap:6px;justify-content:flex-end;">
                                    <a href="{{ route('employees.show', $person->id) }}" class="th-btn th-btn-navy th-btn-sm">Profile &amp; Message</a>
                                    @perm('employees.manage')
                                        <a href="{{ route('employees.edit', $person->id) }}" class="th-btn th-btn-secondary th-btn-sm">Edit</a>
                                    @endperm
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div style="padding:12px 20px;border-top:1px solid var(--border-subtle);">
            {{ $people->links() }}
        </div>
    @endif
</div>

@perm('employees.manage')
<div class="th-modal-backdrop" id="modal-bulk-import">
    <div class="th-modal">
        <div class="th-modal-header">
            <h3 class="th-card-title">Bulk Import Staff (CSV)</h3>
            <button type="button" class="th-btn th-btn-ghost th-btn-sm" data-modal-close>&times;</button>
        </div>
        <div class="th-modal-body">
            <p class="th-text-muted" style="margin-top:0;">CSV columns: <code>first_name, last_name, phone, whatsapp_number, sms_number, email, department, job_title, start_date</code>.</p>
            <form method="POST" action="{{ route('employees.import') }}" enctype="multipart/form-data" class="th-stack">
                @csrf
                <div class="th-field">
                    <label class="th-label">Company *</label>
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
