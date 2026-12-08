@extends('layouts.app')

@section('title', 'Leave Management')
@section('page_title', 'Leave Management')
@section('breadcrumbs')
    <span>HR Management</span> <span>/</span> <span>Leave Management</span>
@endsection

@section('content')
<div class="th-between th-mb-3">
    <div>
        <h2 style="font-size:18px;font-weight:700;">Leave Dashboard, Approval Queue &amp; Balances</h2>
        <div class="th-text-muted">Manage leave applications, approval workflows, and annual entitlement balances.</div>
    </div>
    <div class="th-row">
        <a href="{{ route('calendar.index') }}" class="th-btn th-btn-secondary"><i data-lucide="calendar"></i> Leave Calendar</a>
        <button type="button" class="th-btn th-btn-primary" data-modal-open="modal-new-leave">
            <i data-lucide="plus"></i> Request Leave
        </button>
    </div>
</div>

<div class="th-grid th-grid-3 th-mb-3">
    <div class="th-metric-card"><div class="th-metric-label">Pending Approval</div><div class="th-metric-value" style="color:#B45309;">{{ $stats['pending'] }}</div></div>
    <div class="th-metric-card"><div class="th-metric-label">Currently On Leave</div><div class="th-metric-value" style="color:#1E40AF;">{{ $stats['approved_active'] }}</div></div>
    <div class="th-metric-card"><div class="th-metric-label">Approved Requests</div><div class="th-metric-value" style="color:#065F46;">{{ $stats['approved_total'] }}</div></div>
</div>

<div class="th-card th-mb-3">
    <div class="th-card-header">
        <h3 class="th-card-title">Leave Requests &amp; Approval Queue</h3>
        <div class="th-row">
            <a href="{{ route('hr.leave') }}" class="th-btn {{ !request('status') ? 'th-btn-navy' : 'th-btn-secondary' }} th-btn-sm">All</a>
            <a href="{{ route('hr.leave', ['status' => 'pending']) }}" class="th-btn {{ request('status') === 'pending' ? 'th-btn-navy' : 'th-btn-secondary' }} th-btn-sm">Pending</a>
            <a href="{{ route('hr.leave', ['status' => 'approved']) }}" class="th-btn {{ request('status') === 'approved' ? 'th-btn-navy' : 'th-btn-secondary' }} th-btn-sm">Approved</a>
        </div>
    </div>
    <div class="th-table-wrap">
        <table class="th-table">
            <thead>
                <tr>
                    <th>Employee</th>
                    <th>Company</th>
                    <th>Leave Type</th>
                    <th>Dates &amp; Duration</th>
                    <th>Reason</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($requests as $lr)
                    <tr>
                        <td><strong>{{ $lr->person?->full_name }}</strong><div class="th-text-muted">{{ $lr->employment?->department?->name }}</div></td>
                        <td>{{ $lr->company?->short_name }}</td>
                        <td><span class="th-badge th-badge-info">{{ ucfirst($lr->leave_type) }}</span></td>
                        <td class="tabular">
                            <strong>{{ $lr->start_date->format('d M') }} – {{ $lr->end_date->format('d M Y') }}</strong>
                            <div class="th-text-muted">{{ $lr->days_count }} day(s)</div>
                        </td>
                        <td style="max-width:240px;">{{ $lr->reason }}</td>
                        <td>
                            <span class="th-badge {{ $lr->status === 'approved' ? 'th-badge-success' : ($lr->status === 'rejected' ? 'th-badge-danger' : 'th-badge-warning') }}">
                                {{ ucfirst($lr->status) }}
                            </span>
                        </td>
                        <td>
                            @if($lr->status === 'pending')
                                @perm('hr.leave.approve')
                                    <div class="th-row" style="gap:6px;">
                                        <form method="POST" action="{{ route('hr.leave.review', $lr->id) }}">
                                            @csrf <input type="hidden" name="decision" value="approved">
                                            <button type="submit" class="th-btn th-btn-success th-btn-sm">Approve</button>
                                        </form>
                                        <form method="POST" action="{{ route('hr.leave.review', $lr->id) }}">
                                            @csrf <input type="hidden" name="decision" value="rejected">
                                            <button type="submit" class="th-btn th-btn-danger th-btn-sm">Reject</button>
                                        </form>
                                    </div>
                                @endperm
                            @else
                                <span class="th-text-muted">{{ $lr->reviewer?->name ?? 'Reviewed' }}</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="th-empty">No leave requests found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div style="padding:12px 20px;">{{ $requests->links() }}</div>
</div>

<!-- Leave Balances -->
<div class="th-card">
    <div class="th-card-header"><h3 class="th-card-title">{{ now()->year }} Staff Leave Balances</h3></div>
    <div class="th-table-wrap">
        <table class="th-table">
            <thead><tr><th>Employee</th><th>Company</th><th>Type</th><th>Entitled</th><th>Used</th><th>Remaining</th></tr></thead>
            <tbody>
                @foreach($balances->take(20) as $bal)
                    <tr>
                        <td><strong>{{ $bal->person?->full_name }}</strong></td>
                        <td>{{ $bal->company?->short_name }}</td>
                        <td>{{ ucfirst($bal->leave_type) }}</td>
                        <td class="tabular">{{ $bal->entitled_days }}</td>
                        <td class="tabular">{{ $bal->used_days }}</td>
                        <td class="tabular"><strong>{{ $bal->remaining_days }} days</strong></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<div class="th-modal-backdrop" id="modal-new-leave">
    <div class="th-modal">
        <div class="th-modal-header">
            <h3 class="th-card-title">Submit Leave Request</h3>
            <button type="button" class="th-btn th-btn-ghost th-btn-sm" data-modal-close>&times;</button>
        </div>
        <div class="th-modal-body">
            <form method="POST" action="{{ route('hr.leave.store') }}" class="th-stack">
                @csrf
                <div class="th-field">
                    <label class="th-label">Employee *</label>
                    <select name="employment_id" class="th-select" required>
                        @foreach($employments as $emp)
                            <option value="{{ $emp->id }}">{{ $emp->person?->full_name }} ({{ $emp->company?->short_name }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="th-form-grid">
                    <div class="th-field">
                        <label class="th-label">Leave Type *</label>
                        <select name="leave_type" class="th-select">
                            <option value="annual">Annual Leave</option>
                            <option value="sick">Sick Leave</option>
                            <option value="maternity">Maternity Leave</option>
                            <option value="paternity">Paternity Leave</option>
                            <option value="compassionate">Compassionate Leave</option>
                            <option value="study">Study Leave</option>
                            <option value="unpaid">Unpaid Leave</option>
                        </select>
                    </div>
                    <div class="th-field">
                        <label class="th-label">Start Date *</label>
                        <input type="date" name="start_date" value="{{ now()->addDays(3)->toDateString() }}" class="th-input" required>
                    </div>
                    <div class="th-field th-field-full">
                        <label class="th-label">End Date *</label>
                        <input type="date" name="end_date" value="{{ now()->addDays(5)->toDateString() }}" class="th-input" required>
                    </div>
                </div>
                <div class="th-field">
                    <label class="th-label">Reason *</label>
                    <textarea name="reason" class="th-textarea" rows="3" required></textarea>
                </div>
                <div class="th-row" style="justify-content:flex-end;">
                    <button type="button" class="th-btn th-btn-secondary" data-modal-close>Cancel</button>
                    <button type="submit" class="th-btn th-btn-primary">Submit Request</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
