@extends('layouts.app')

@section('title', $person->full_name)
@section('page_title', 'Employee Profile')
@section('breadcrumbs')
    <a href="{{ route('employees.index') }}">Employees</a> <span>/</span> <span>{{ $person->full_name }}</span>
@endsection

@section('content')
@php $primary = $person->employments->sortByDesc('is_primary')->first(); @endphp

<!-- Clean Profile Header -->
<div class="th-card th-mb-3">
    <div class="th-card-body th-between">
        <div class="th-row" style="gap:18px;">
            @if($person->photoUrl())
                <img src="{{ $person->photoUrl() }}" alt="{{ $person->full_name }}" class="th-avatar th-avatar-xl">
            @else
                <div class="th-avatar th-avatar-xl">{{ $person->initials }}</div>
            @endif
            <div>
                <div class="th-row" style="gap:8px;">
                    <h2 style="font-size:21px;font-weight:700;color:var(--navy-900);">{{ $person->full_name }}</h2>
                    @if($person->preferred_name)
                        <span class="th-badge th-badge-neutral">"{{ $person->preferred_name }}"</span>
                    @endif
                    <span class="th-badge {{ ($primary?->employment_status === 'active') ? 'th-badge-success' : 'th-badge-warning' }}">
                        {{ ucfirst(str_replace('_', ' ', $primary?->employment_status ?? 'active')) }}
                    </span>
                </div>
                <div style="font-size:14px;color:var(--text-secondary);margin-top:3px;">
                    <strong>{{ $primary?->job_title ?? 'Staff Member' }}</strong>
                    @if($primary?->department) · {{ $primary->department->name }} @endif
                </div>
                <div class="th-row th-mt-2" style="gap:8px;">
                    <span class="th-text-muted">Ref: <code>{{ $person->staff_reference }}</code></span>
                    @foreach($person->employments as $emp)
                        <span class="th-badge th-badge-info" style="border-left:3px solid {{ $emp->company?->primary_color ?? '#1E4E8C' }};">
                            {{ $emp->company?->short_name }} ({{ $emp->staff_id }})
                        </span>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="th-row">
            @if($isSelf)
                <button type="button" class="th-btn th-btn-secondary" data-modal-open="modal-profile-change">
                    <i data-lucide="edit-3"></i> Request Info Correction
                </button>
            @endif
            @perm('employees.manage')
                <button type="button" class="th-btn th-btn-secondary" data-modal-open="modal-assign-company">
                    <i data-lucide="building-2"></i> Assign Company
                </button>
                <button type="button" class="th-btn th-btn-secondary" data-modal-open="modal-transfer">
                    <i data-lucide="arrow-left-right"></i> Transfer
                </button>
                <a href="{{ route('employees.edit', $person->id) }}" class="th-btn th-btn-primary">
                    <i data-lucide="pencil"></i> Edit Profile
                </a>
            @endperm
        </div>
    </div>
</div>

<!-- 9 Profile Tabs -->
@php
    $tabs = [
        'overview' => 'Overview',
        'personal' => 'Personal Information',
        'employment' => 'Employment (' . $person->employments->count() . ')',
        'documents' => 'Documents (' . $person->documents->count() . ')',
        'training' => 'Training (' . $person->trainingRecords->count() . ')',
        'leave' => 'Leave (' . $person->leaveRequests->count() . ')',
        'performance' => 'Performance',
        'communications' => 'Communications',
        'activity' => 'Activity History',
    ];
@endphp
<div class="th-tabs">
    @foreach($tabs as $key => $label)
        <a href="{{ route('employees.show', ['person' => $person->id, 'tab' => $key]) }}" class="th-tab {{ $activeTab === $key ? 'active' : '' }}">
            {{ $label }}
        </a>
    @endforeach
</div>

<!-- TAB: OVERVIEW -->
@if($activeTab === 'overview')
    <div class="th-grid th-grid-2">
        <div class="th-card">
            <div class="th-card-header"><h3 class="th-card-title">Central Profile Summary</h3></div>
            <div class="th-card-body th-stack" style="gap:10px;font-size:13.5px;">
                <div class="th-between"><span class="th-text-muted">Work Email</span><strong>{{ $person->work_email ?? '—' }}</strong></div>
                <div class="th-between"><span class="th-text-muted">Primary Phone</span><strong class="tabular">{{ $person->phone_primary ?? '—' }}</strong></div>
                <div class="th-between"><span class="th-text-muted">WhatsApp Number</span><strong class="tabular">{{ $person->whatsapp_number ?? '—' }}</strong></div>
                <div class="th-between"><span class="th-text-muted">WhatsApp Consent</span>
                    <span class="th-badge {{ $person->whatsapp_opt_in ? 'th-badge-success' : 'th-badge-neutral' }}">{{ $person->whatsapp_opt_in ? 'Opted In' : 'Not Opted In' }}</span>
                </div>
                <div class="th-between"><span class="th-text-muted">Birthday (Day/Month)</span><strong>{{ $person->birthday_month_day ?? '—' }}</strong></div>
                <div class="th-between"><span class="th-text-muted">Portal Login</span>
                    <strong>{{ $person->user ? ucfirst($person->user->status) . ' (' . $person->user->primaryRoleName() . ')' : 'No Login (External Comms Only)' }}</strong>
                </div>
                @if($person->retention_until)
                    <div class="th-alert th-alert-warning" style="margin:6px 0 0;">
                        <div><strong>Nigeria Labour Act Retention Lock:</strong> Statutory retention active until {{ $person->retention_until->format('d M Y') }}.</div>
                    </div>
                @endif
            </div>
        </div>

        <div class="th-card">
            <div class="th-card-header"><h3 class="th-card-title">Qualifications &amp; Active Assignments</h3></div>
            <div class="th-card-body th-stack">
                <div>
                    <div class="th-label th-mb-2">Qualifications</div>
                    @if(!empty($person->qualifications))
                        <ul style="margin:0;padding-left:18px;color:var(--text-secondary);">
                            @foreach($person->qualifications as $q)
                                <li style="margin-bottom:4px;">{{ $q }}</li>
                            @endforeach
                        </ul>
                    @else
                        <div class="th-text-muted">No qualifications listed.</div>
                    @endif
                </div>
                <div>
                    <div class="th-label th-mb-2">Company Assignments ({{ $person->employments->count() }})</div>
                    @foreach($person->employments as $emp)
                        <div style="padding:10px 12px;border:1px solid var(--border-subtle);border-left:4px solid {{ $emp->company?->primary_color }};border-radius:6px;margin-bottom:8px;">
                            <div class="th-between">
                                <strong>{{ $emp->company?->name }}</strong>
                                <span class="th-badge th-badge-neutral">{{ $emp->staff_id }}</span>
                            </div>
                            <div class="th-text-muted">{{ $emp->job_title }} · {{ $emp->department?->name ?? 'General' }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    @if($person->profileChangeRequests->where('status', 'pending')->isNotEmpty())
        <div class="th-card th-mt-3">
            <div class="th-card-header"><h3 class="th-card-title">Pending Profile Change Requests</h3></div>
            <div class="th-card-body th-stack">
                @foreach($person->profileChangeRequests->where('status', 'pending') as $pcr)
                    <div style="padding:12px;background:var(--warning-bg);border:1px solid var(--warning-border);border-radius:8px;" class="th-between">
                        <div>
                            <strong>Requested updates:</strong> {{ json_encode($pcr->requested_changes) }}
                            <div class="th-text-muted">Reason: {{ $pcr->reason }}</div>
                        </div>
                        @perm('employees.manage')
                        <div class="th-row">
                            <form method="POST" action="{{ route('employees.profile-change.review', $pcr->id) }}">
                                @csrf <input type="hidden" name="decision" value="approved">
                                <button type="submit" class="th-btn th-btn-success th-btn-sm">Approve</button>
                            </form>
                            <form method="POST" action="{{ route('employees.profile-change.review', $pcr->id) }}">
                                @csrf <input type="hidden" name="decision" value="rejected">
                                <button type="submit" class="th-btn th-btn-danger th-btn-sm">Reject</button>
                            </form>
                        </div>
                        @endperm
                    </div>
                @endforeach
            </div>
        </div>
    @endif

<!-- TAB: PERSONAL INFORMATION (SENSITIVE PII PROTECTED) -->
@elseif($activeTab === 'personal')
    <div class="th-card">
        <div class="th-card-header">
            <div>
                <h3 class="th-card-title">Personal &amp; Statutory Details</h3>
                <div class="th-card-subtitle">Protected under NDPA data minimisation. Sensitive fields are hidden without <code>employees.view_sensitive</code> permission.</div>
            </div>
            <span class="th-badge {{ $canViewSensitive ? 'th-badge-success' : 'th-badge-warning' }}">
                {{ $canViewSensitive ? 'Authorised Sensitive View' : 'Restricted View (PII Masked)' }}
            </span>
        </div>
        <div class="th-card-body">
            @if(!$canViewSensitive)
                <div class="th-alert th-alert-warning">
                    <div>Sensitive personal details (Full Date of Birth, NIN, NITF, Residential Address, Emergency Contact) are restricted to authorised HR Administrators and the employee.</div>
                </div>
            @endif
            <div class="th-grid th-grid-2" style="gap:14px;">
                <div><span class="th-text-muted">Full Legal Name</span><div style="font-weight:600;">{{ $person->full_name }}</div></div>
                <div><span class="th-text-muted">Gender / Marital Status</span><div style="font-weight:600;">{{ $person->gender ?? '—' }} · {{ $canViewSensitive ? ($person->marital_status ?? '—') : 'Restricted' }}</div></div>
                <div><span class="th-text-muted">Date of Birth</span><div style="font-weight:600;">{{ $canViewSensitive ? ($person->date_of_birth?->format('d M Y') ?? '—') : ($person->birthday_month_day . ' (Year Hidden)') }}</div></div>
                <div><span class="th-text-muted">Nationality / State of Origin</span><div style="font-weight:600;">{{ $person->nationality }} · {{ $canViewSensitive ? ($person->state_of_origin ?? '—') : 'Restricted' }}</div></div>
                <div><span class="th-text-muted">National ID (NIN)</span><div style="font-weight:600;">{{ $canViewSensitive ? ($person->national_id_number ?? '—') : '•••••••••••' }}</div></div>
                <div><span class="th-text-muted">NITF / Tax Reference</span><div style="font-weight:600;">{{ $canViewSensitive ? ($person->nitf_number ?? '—') : '•••••••••••' }}</div></div>
                <div><span class="th-text-muted">Personal Email</span><div style="font-weight:600;">{{ $canViewSensitive ? ($person->personal_email ?? '—') : 'Restricted' }}</div></div>
                <div><span class="th-text-muted">Residential Address</span><div style="font-weight:600;">{{ $canViewSensitive ? trim(($person->address ?? '') . ' ' . ($person->city ?? '')) : 'Restricted' }}</div></div>
                <div><span class="th-text-muted">Emergency Contact</span><div style="font-weight:600;">{{ $canViewSensitive ? ($person->emergency_contact_name . ' (' . $person->emergency_contact_relationship . ') — ' . $person->emergency_contact_phone) : 'Restricted' }}</div></div>
                <div><span class="th-text-muted">NDPA Privacy Acceptance</span><div style="font-weight:600;">{{ $person->privacy_notice_accepted_at?->format('d M Y') ?? 'Pending' }}</div></div>
            </div>
        </div>
    </div>

<!-- TAB: EMPLOYMENT (MULTI-COMPANY ASSIGNMENTS & MOVEMENTS) -->
@elseif($activeTab === 'employment')
    <div class="th-card th-mb-3">
        <div class="th-card-header">
            <h3 class="th-card-title">Company Employment Assignments</h3>
            @perm('employees.manage')
                <button type="button" class="th-btn th-btn-primary th-btn-sm" data-modal-open="modal-assign-company">
                    <i data-lucide="plus"></i> Add Company Assignment
                </button>
            @endperm
        </div>
        <div class="th-table-wrap">
            <table class="th-table">
                <thead>
                    <tr>
                        <th>Company</th>
                        <th>Staff ID</th>
                        <th>Department</th>
                        <th>Job Title</th>
                        <th>Type</th>
                        <th>Start / End</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($person->employments as $emp)
                        <tr>
                            <td><strong>{{ $emp->company?->name }}</strong> @if($emp->is_primary)<span class="th-badge th-badge-info" style="font-size:10px;">Primary</span>@endif</td>
                            <td><code>{{ $emp->staff_id }}</code></td>
                            <td>{{ $emp->department?->name ?? '—' }}</td>
                            <td>{{ $emp->job_title }}</td>
                            <td>{{ ucfirst(str_replace('_', ' ', $emp->employment_type)) }}</td>
                            <td class="tabular">{{ $emp->start_date?->format('d M Y') }} @if($emp->end_date) → {{ $emp->end_date->format('d M Y') }} @endif</td>
                            <td><span class="th-badge {{ $emp->employment_status === 'active' ? 'th-badge-success' : 'th-badge-warning' }}">{{ ucfirst(str_replace('_', ' ', $emp->employment_status)) }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="th-card">
        <div class="th-card-header"><h3 class="th-card-title">Career &amp; Movement History</h3></div>
        <div class="th-table-wrap">
            <table class="th-table">
                <thead><tr><th>Date</th><th>Movement</th><th>From</th><th>To</th><th>Title</th><th>Notes</th></tr></thead>
                <tbody>
                    @forelse($person->movements as $mv)
                        <tr>
                            <td class="tabular">{{ $mv->effective_date?->format('d M Y') }}</td>
                            <td><span class="th-badge th-badge-info">{{ ucfirst(str_replace('_', ' ', $mv->movement_type)) }}</span></td>
                            <td>{{ $mv->fromCompany?->short_name ?? '—' }}</td>
                            <td>{{ $mv->toCompany?->short_name ?? '—' }}</td>
                            <td>{{ $mv->new_job_title ?? '—' }}</td>
                            <td class="th-text-muted">{{ $mv->notes ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="th-empty">No movement records.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

<!-- TAB: DOCUMENTS -->
@elseif($activeTab === 'documents')
    <div class="th-card">
        <div class="th-card-header">
            <h3 class="th-card-title">Private Staff Documents</h3>
            <span class="th-text-muted">Stored privately — authenticated downloads only</span>
        </div>
        <div class="th-table-wrap">
            <table class="th-table">
                <thead><tr><th>Document Title</th><th>Category</th><th>Company</th><th>Version</th><th>Expiry</th><th>Download</th></tr></thead>
                <tbody>
                    @forelse($person->documents as $doc)
                        <tr>
                            <td><strong>{{ $doc->title }}</strong><div class="th-text-muted">{{ $doc->original_filename }} ({{ $doc->human_size }})</div></td>
                            <td><span class="th-badge th-badge-neutral">{{ ucfirst($doc->category) }}</span></td>
                            <td>{{ $doc->company?->short_name ?? 'Group' }}</td>
                            <td>v{{ $doc->version }}</td>
                            <td class="tabular">{{ $doc->expiry_date?->format('d M Y') ?? 'No Expiry' }}</td>
                            <td><a href="{{ route('hr.documents.download', $doc->id) }}" class="th-btn th-btn-secondary th-btn-sm"><i data-lucide="download"></i> Download</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="th-empty">No documents uploaded for this employee.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

<!-- TAB: TRAINING -->
@elseif($activeTab === 'training')
    <div class="th-card">
        <div class="th-card-header"><h3 class="th-card-title">Training &amp; Certifications</h3></div>
        <div class="th-table-wrap">
            <table class="th-table">
                <thead><tr><th>Programme</th><th>Provider</th><th>Assigned</th><th>Due</th><th>Status</th><th>Cert Expiry</th></tr></thead>
                <tbody>
                    @forelse($person->trainingRecords as $tr)
                        <tr>
                            <td><strong>{{ $tr->title }}</strong><div class="th-text-muted">{{ $tr->category }}</div></td>
                            <td>{{ $tr->provider ?? '—' }}</td>
                            <td class="tabular">{{ $tr->assigned_date?->format('d M Y') }}</td>
                            <td class="tabular">{{ $tr->due_date?->format('d M Y') ?? '—' }}</td>
                            <td><span class="th-badge {{ $tr->status === 'completed' ? 'th-badge-success' : ($tr->status === 'overdue' ? 'th-badge-danger' : 'th-badge-warning') }}">{{ ucfirst(str_replace('_', ' ', $tr->status)) }}</span></td>
                            <td class="tabular">{{ $tr->certificate_expiry_date?->format('d M Y') ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="th-empty">No training records assigned.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

<!-- TAB: LEAVE -->
@elseif($activeTab === 'leave')
    <div class="th-grid th-grid-3 th-mb-3">
        @foreach($person->leaveBalances as $bal)
            <div class="th-metric-card">
                <div class="th-metric-label">{{ ucfirst($bal->leave_type) }} Leave ({{ $bal->year }})</div>
                <div class="th-metric-value">{{ $bal->remaining_days }} <span style="font-size:13px;font-weight:500;color:var(--text-muted);">days left</span></div>
                <div class="th-metric-meta">{{ $bal->used_days }} used of {{ $bal->entitled_days }} entitled</div>
            </div>
        @endforeach
    </div>
    <div class="th-card">
        <div class="th-card-header"><h3 class="th-card-title">Leave Request History</h3></div>
        <div class="th-table-wrap">
            <table class="th-table">
                <thead><tr><th>Type</th><th>Dates</th><th>Days</th><th>Reason</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse($person->leaveRequests as $lr)
                        <tr>
                            <td><strong>{{ ucfirst($lr->leave_type) }}</strong></td>
                            <td class="tabular">{{ $lr->start_date->format('d M Y') }} — {{ $lr->end_date->format('d M Y') }}</td>
                            <td class="tabular">{{ $lr->days_count }}</td>
                            <td>{{ $lr->reason }}</td>
                            <td><span class="th-badge {{ $lr->status === 'approved' ? 'th-badge-success' : ($lr->status === 'rejected' ? 'th-badge-danger' : 'th-badge-warning') }}">{{ ucfirst($lr->status) }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="th-empty">No leave requests found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

<!-- TAB: PERFORMANCE -->
@elseif($activeTab === 'performance')
    <div class="th-card">
        <div class="th-card-header"><h3 class="th-card-title">Performance Appraisals</h3></div>
        <div class="th-card-body th-stack">
            @forelse($person->performanceReviews as $rev)
                <div style="padding:16px;border:1px solid var(--border-subtle);border-radius:8px;">
                    <div class="th-between">
                        <strong>{{ $rev->cycle?->name }}</strong>
                        <span class="th-badge th-badge-info">Rating: {{ $rev->rating }}/5.0 · {{ ucfirst($rev->status) }}</span>
                    </div>
                    <p style="margin:8px 0 6px;color:var(--text-secondary);">{{ $rev->manager_assessment }}</p>
                    @if($rev->development_plan)
                        <div class="th-text-muted"><strong>Development Plan:</strong> {{ $rev->development_plan }}</div>
                    @endif
                </div>
            @empty
                <div class="th-empty">No performance reviews recorded yet.</div>
            @endforelse
        </div>
    </div>

<!-- TAB: COMMUNICATIONS -->
@elseif($activeTab === 'communications')
    <div class="th-card">
        <div class="th-card-header"><h3 class="th-card-title">Announcements &amp; Policy Acknowledgements</h3></div>
        <div class="th-table-wrap">
            <table class="th-table">
                <thead><tr><th>Subject</th><th>Sent</th><th>Email</th><th>WhatsApp</th><th>Acknowledgement</th></tr></thead>
                <tbody>
                    @forelse($person->messageRecipients as $rec)
                        <tr>
                            <td><strong>{{ $rec->message?->subject }}</strong></td>
                            <td class="tabular">{{ $rec->delivered_at?->format('d M Y H:i') ?? 'Pending' }}</td>
                            <td><span class="th-badge th-badge-neutral">{{ ucfirst(str_replace('_', ' ', $rec->email_status)) }}</span></td>
                            <td><span class="th-badge th-badge-neutral">{{ ucfirst(str_replace('_', ' ', $rec->whatsapp_status)) }}</span></td>
                            <td>
                                @if($rec->acknowledged_at)
                                    <span class="th-badge th-badge-success">Acknowledged {{ $rec->acknowledged_at->format('d M') }}</span>
                                @elseif($rec->message?->require_acknowledgement)
                                    <form method="POST" action="{{ route('communications.acknowledge', $rec->acknowledgement_token) }}">
                                        @csrf
                                        <button type="submit" class="th-btn th-btn-primary th-btn-sm">Click to Acknowledge</button>
                                    </form>
                                @else
                                    <span class="th-text-muted">Not required</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="th-empty">No communications sent to this employee yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

<!-- TAB: ACTIVITY HISTORY -->
@elseif($activeTab === 'activity')
    <div class="th-card">
        <div class="th-card-header"><h3 class="th-card-title">Audit &amp; Activity History</h3></div>
        <div class="th-table-wrap">
            <table class="th-table">
                <thead><tr><th>Timestamp</th><th>Action</th><th>Performed By</th><th>Description</th></tr></thead>
                <tbody>
                    @forelse($activityLogs as $log)
                        <tr>
                            <td class="tabular">{{ $log->created_at?->format('d M Y, H:i') }}</td>
                            <td><code>{{ $log->action }}</code></td>
                            <td>{{ $log->user?->name ?? 'System' }}</td>
                            <td>{{ $log->description }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="th-empty">No recent activity entries.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endif

<!-- MODAL: Assign Additional Company -->
@perm('employees.manage')
<div class="th-modal-backdrop" id="modal-assign-company">
    <div class="th-modal">
        <div class="th-modal-header">
            <h3 class="th-card-title">Assign Additional Company to {{ $person->full_name }}</h3>
            <button type="button" class="th-btn th-btn-ghost th-btn-sm" data-modal-close>&times;</button>
        </div>
        <div class="th-modal-body">
            <p class="th-text-muted" style="margin-top:0;">Links a new employment record to {{ $person->staff_reference }} without duplicating their central profile or birthday.</p>
            <form method="POST" action="{{ route('employees.assignments.store', $person->id) }}" class="th-stack">
                @csrf
                <div class="th-form-grid">
                    <div class="th-field">
                        <label class="th-label">Company *</label>
                        <select name="company_id" class="th-select" required>
                            @foreach($companies as $co)<option value="{{ $co->id }}">{{ $co->name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="th-field">
                        <label class="th-label">Department</label>
                        <select name="department_id" class="th-select">
                            <option value="">Select...</option>
                            @foreach($departments as $d)<option value="{{ $d->id }}">{{ $d->company?->code }} — {{ $d->name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="th-field">
                        <label class="th-label">Company Staff ID *</label>
                        <input type="text" name="staff_id" class="th-input" required placeholder="e.g. WLG-012">
                    </div>
                    <div class="th-field">
                        <label class="th-label">Job Title *</label>
                        <input type="text" name="job_title" class="th-input" required>
                    </div>
                    <div class="th-field">
                        <label class="th-label">Employment Type</label>
                        <select name="employment_type" class="th-select">
                            <option value="part_time">Part-Time</option>
                            <option value="full_time">Full-Time</option>
                            <option value="contract">Contract</option>
                        </select>
                    </div>
                    <div class="th-field">
                        <label class="th-label">Status</label>
                        <select name="employment_status" class="th-select">
                            <option value="active">Active</option>
                            <option value="probation">Probation</option>
                        </select>
                    </div>
                    <div class="th-field th-field-full">
                        <label class="th-label">Start Date *</label>
                        <input type="date" name="start_date" value="{{ now()->toDateString() }}" class="th-input" required>
                    </div>
                </div>
                <div class="th-row" style="justify-content:flex-end;">
                    <button type="button" class="th-btn th-btn-secondary" data-modal-close>Cancel</button>
                    <button type="submit" class="th-btn th-btn-primary">Create Assignment</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL: Transfer Employee -->
<div class="th-modal-backdrop" id="modal-transfer">
    <div class="th-modal">
        <div class="th-modal-header">
            <h3 class="th-card-title">Transfer / Promote {{ $person->full_name }}</h3>
            <button type="button" class="th-btn th-btn-ghost th-btn-sm" data-modal-close>&times;</button>
        </div>
        <div class="th-modal-body">
            <form method="POST" action="{{ route('employees.transfer', $person->id) }}" class="th-stack">
                @csrf
                <div class="th-field">
                    <label class="th-label">Employment Record to Transfer *</label>
                    <select name="employment_id" class="th-select" required>
                        @foreach($person->employments as $emp)
                            <option value="{{ $emp->id }}">{{ $emp->company?->short_name }} ({{ $emp->staff_id }}) — {{ $emp->job_title }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="th-form-grid">
                    <div class="th-field">
                        <label class="th-label">Destination Company *</label>
                        <select name="to_company_id" class="th-select" required>
                            @foreach($companies as $co)<option value="{{ $co->id }}">{{ $co->name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="th-field">
                        <label class="th-label">Destination Department</label>
                        <select name="to_department_id" class="th-select">
                            <option value="">Select...</option>
                            @foreach($departments as $d)<option value="{{ $d->id }}">{{ $d->company?->code }} — {{ $d->name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="th-field">
                        <label class="th-label">New Job Title *</label>
                        <input type="text" name="new_job_title" class="th-input" required>
                    </div>
                    <div class="th-field">
                        <label class="th-label">Effective Date *</label>
                        <input type="date" name="effective_date" value="{{ now()->toDateString() }}" class="th-input" required>
                    </div>
                </div>
                <div class="th-field">
                    <label class="th-label">Notes</label>
                    <textarea name="notes" class="th-textarea" rows="2"></textarea>
                </div>
                <div class="th-row" style="justify-content:flex-end;">
                    <button type="button" class="th-btn th-btn-secondary" data-modal-close>Cancel</button>
                    <button type="submit" class="th-btn th-btn-primary">Confirm Transfer</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endperm

<!-- MODAL: Self-Service Profile Correction Request -->
<div class="th-modal-backdrop" id="modal-profile-change">
    <div class="th-modal">
        <div class="th-modal-header">
            <h3 class="th-card-title">Request Personal Info Update</h3>
            <button type="button" class="th-btn th-btn-ghost th-btn-sm" data-modal-close>&times;</button>
        </div>
        <div class="th-modal-body">
            <form method="POST" action="{{ route('employees.profile-change.request', $person->id) }}" class="th-stack">
                @csrf
                <div class="th-field">
                    <label class="th-label">Updated Phone Number</label>
                    <input type="text" name="phone_primary" class="th-input" placeholder="{{ $person->phone_primary }}">
                </div>
                <div class="th-field">
                    <label class="th-label">Updated Personal Email</label>
                    <input type="email" name="personal_email" class="th-input" placeholder="{{ $person->personal_email }}">
                </div>
                <div class="th-field">
                    <label class="th-label">Updated Residential Address</label>
                    <input type="text" name="address" class="th-input">
                </div>
                <div class="th-field">
                    <label class="th-label">Updated Emergency Contact Phone</label>
                    <input type="text" name="emergency_contact_phone" class="th-input">
                </div>
                <div class="th-field">
                    <label class="th-label">Reason for Correction *</label>
                    <textarea name="reason" class="th-textarea" required rows="2"></textarea>
                </div>
                <div class="th-row" style="justify-content:flex-end;">
                    <button type="button" class="th-btn th-btn-secondary" data-modal-close>Cancel</button>
                    <button type="submit" class="th-btn th-btn-primary">Submit for HR Approval</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
