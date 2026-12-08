@extends('layouts.app')

@section('title', 'Overview')
@section('page_title', 'Overview')
@section('breadcrumbs')
    <span>Overview</span>
@endsection

@section('content')
<!-- Clean Identity & Welcome Strip -->
<div class="th-card th-mb-3">
    <div class="th-card-body th-between">
        <div>
            <h2 style="font-size:20px;font-weight:700;color:var(--navy-900);">
                {{ $greeting }}, {{ explode(' ', $currentUser->name)[0] }}
            </h2>
            <div class="th-cobrand-strip th-mt-1" style="font-size:10.5px;">
                <span>SOL-TAYLOR INVESTMENTS LIMITED</span><span class="th-cobrand-sep">|</span>
                <span>MEAT CONNOISSEUR NIGERIA</span><span class="th-cobrand-sep">|</span>
                <span>WARE LOG CO LTD</span>
            </div>
        </div>
        <div class="th-row">
            <span class="th-text-muted" style="font-size:12.5px;">{{ $today->format('D, d M Y') }} · WAT</span>
            @perm('employees.manage')
                <a href="{{ route('employees.create') }}" class="th-btn th-btn-primary">
                    <i data-lucide="user-plus"></i> Add Staff
                </a>
            @endperm
            @perm('communications.manage')
                <a href="{{ route('communications.create') }}" class="th-btn th-btn-secondary">
                    <i data-lucide="send"></i> Send Message
                </a>
            @endperm
        </div>
    </div>
</div>

<!-- Key Real-Database Counters (Clean 4-Card Row) -->
<div class="th-grid th-grid-4 th-mb-3">
    <a href="{{ route('employees.index') }}" class="th-metric-card">
        <div class="th-metric-top">
            <span class="th-metric-label">Total Registered Staff</span>
            <span class="th-metric-icon"><i data-lucide="users" style="width:16px;height:16px;"></i></span>
        </div>
        <div class="th-metric-value">{{ $totalStaff }}</div>
        <div class="th-metric-meta">{{ $activeStaff }} active across {{ $activeCompany ? $activeCompany->name : 'all companies' }}</div>
    </a>

    <a href="{{ route('celebrations.index') }}" class="th-metric-card">
        <div class="th-metric-top">
            <span class="th-metric-label">Upcoming Birthdays</span>
            <span class="th-metric-icon" style="background:var(--warning-bg);color:var(--warning-text);"><i data-lucide="cake" style="width:16px;height:16px;"></i></span>
        </div>
        <div class="th-metric-value">{{ $upcomingBirthdays->count() }}</div>
        <div class="th-metric-meta">Next 30 days</div>
    </a>

    <a href="{{ route('communications.index') }}" class="th-metric-card">
        <div class="th-metric-top">
            <span class="th-metric-label">Recent Messages</span>
            <span class="th-metric-icon" style="background:var(--info-bg);color:var(--info-text);"><i data-lucide="message-square" style="width:16px;height:16px;"></i></span>
        </div>
        <div class="th-metric-value">{{ $recentDirectMessages->count() + $recentBroadcasts->count() }}</div>
        <div class="th-metric-meta">WhatsApp, SMS &amp; broadcasts</div>
    </a>

    <a href="{{ route('celebrations.approvals') }}" class="th-metric-card">
        <div class="th-metric-top">
            <span class="th-metric-label">Pending Approvals</span>
            <span class="th-metric-icon" style="background:{{ $pendingApprovalsTotal > 0 ? 'var(--warning-bg)' : 'var(--success-bg)' }};color:{{ $pendingApprovalsTotal > 0 ? 'var(--warning-text)' : 'var(--success-text)' }};"><i data-lucide="clipboard-check" style="width:16px;height:16px;"></i></span>
        </div>
        <div class="th-metric-value">{{ $pendingApprovalsTotal }}</div>
        <div class="th-metric-meta">Birthdays, leave &amp; notices</div>
    </a>
</div>

<!-- Staff Across the Three Participating Companies -->
<div class="th-between th-mb-2">
    <h3 style="font-size:15px;font-weight:700;">Staff Across Companies</h3>
    @perm('companies.view')
        <a href="{{ route('companies.index') }}" class="th-text-muted" style="font-weight:600;">Manage Companies &rarr;</a>
    @endperm
</div>
<div class="th-grid th-grid-3 th-mb-3">
    @foreach($companies as $co)
        <div class="th-company-card">
            <div class="th-company-band" style="background:{{ $co->primary_color }};"></div>
            <div class="th-company-card-body">
                <div class="th-row" style="gap:12px;margin-bottom:14px;">
                    <img src="{{ $co->logoUrl() }}" alt="{{ $co->name }}" style="width:40px;height:40px;border-radius:8px;flex-shrink:0;">
                    <div style="min-width:0;flex:1;">
                        <div style="font-weight:700;font-size:14px;color:var(--navy-900);">{{ $co->name }}</div>
                        <div class="th-text-muted" style="font-size:11.5px;">{{ $co->code }}</div>
                    </div>
                </div>
                <div class="th-between" style="margin-top:auto;padding-top:10px;border-top:1px solid var(--border-subtle);">
                    <div>
                        <span class="tabular" style="font-size:22px;font-weight:800;color:{{ $co->primary_color }};">{{ $co->active_staff_count }}</span>
                        <span class="th-text-muted" style="margin-left:4px;">active staff</span>
                    </div>
                    <a href="{{ route('employees.index', ['company_id' => $co->id]) }}" class="th-btn th-btn-secondary th-btn-sm">View Staff</a>
                </div>
            </div>
        </div>
    @endforeach
</div>

<!-- Recent Staff Additions & Pending Approvals -->
<div class="th-grid th-grid-2 th-mb-3">
    <div class="th-card">
        <div class="th-card-header">
            <h3 class="th-card-title">Recent Staff Additions</h3>
            <a href="{{ route('employees.index') }}" class="th-btn th-btn-secondary th-btn-sm">All Staff</a>
        </div>
        <div class="th-card-body" style="padding:0;">
            @if($recentStaff->isEmpty())
                <div class="th-empty">
                    <p style="margin:0 0 12px;font-weight:600;color:var(--text-primary);">No staff records yet.</p>
                    <p class="th-text-muted" style="margin:0 0 14px;">Add your first employee to get started.</p>
                    @perm('employees.manage')
                        <a href="{{ route('employees.create') }}" class="th-btn th-btn-primary th-btn-sm"><i data-lucide="user-plus"></i> Add First Employee</a>
                    @endperm
                </div>
            @else
                <div class="th-table-wrap">
                    <table class="th-table">
                        <thead><tr><th>Staff Member</th><th>Company</th><th>Role</th></tr></thead>
                        <tbody>
                            @foreach($recentStaff as $p)
                                @php $emp = $p->employments->sortByDesc('is_primary')->first(); @endphp
                                <tr>
                                    <td><a href="{{ route('employees.show', $p->id) }}" style="font-weight:600;">{{ $p->full_name }}</a></td>
                                    <td><span class="th-badge th-badge-neutral">{{ $emp?->company?->code ?? '—' }}</span></td>
                                    <td class="th-text-muted">{{ $emp?->job_title ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <div class="th-card">
        <div class="th-card-header">
            <h3 class="th-card-title">Pending Approvals</h3>
            <span class="th-text-muted">Live workflow queues</span>
        </div>
        <div class="th-card-body th-stack" style="gap:10px;">
            <a href="{{ route('celebrations.approvals', ['status' => 'pending_approval']) }}" class="th-between" style="padding:10px 12px;border:1px solid var(--border-subtle);border-radius:8px;color:var(--text-primary);">
                <span>Birthday Messages Awaiting Approval</span>
                <span class="th-badge {{ $pendingBirthdays > 0 ? 'th-badge-warning' : 'th-badge-neutral' }} tabular">{{ $pendingBirthdays }}</span>
            </a>
            <a href="{{ route('hr.leave', ['status' => 'pending']) }}" class="th-between" style="padding:10px 12px;border:1px solid var(--border-subtle);border-radius:8px;color:var(--text-primary);">
                <span>Leave Requests Pending</span>
                <span class="th-badge {{ $pendingLeaves > 0 ? 'th-badge-warning' : 'th-badge-neutral' }} tabular">{{ $pendingLeaves }}</span>
            </a>
            <a href="{{ route('communications.index', ['status' => 'pending_approval']) }}" class="th-between" style="padding:10px 12px;border:1px solid var(--border-subtle);border-radius:8px;color:var(--text-primary);">
                <span>Scheduled / Pending Broadcasts</span>
                <span class="th-badge {{ $pendingMessages > 0 ? 'th-badge-warning' : 'th-badge-neutral' }} tabular">{{ $pendingMessages }}</span>
            </a>
            <a href="{{ route('settings.index', ['tab' => 'integrations']) }}" class="th-between" style="padding:10px 12px;border:1px solid var(--border-subtle);border-radius:8px;color:var(--text-primary);">
                <span>Check WhatsApp &amp; SMS Integration Status</span>
                <span class="th-text-muted">&rarr;</span>
            </a>
        </div>
    </div>
</div>

<!-- Upcoming Birthdays & Recent Messages -->
<div class="th-grid th-grid-2">
    <div class="th-card">
        <div class="th-card-header">
            <h3 class="th-card-title">Upcoming Birthdays (Next 30 Days)</h3>
            <a href="{{ route('celebrations.index') }}" class="th-btn th-btn-secondary th-btn-sm">Birthday Centre</a>
        </div>
        <div class="th-card-body" style="padding:0;">
            @if($upcomingBirthdays->isEmpty())
                <div class="th-empty">No upcoming birthdays in the next 30 days.</div>
            @else
                <div class="th-table-wrap">
                    <table class="th-table">
                        <thead><tr><th>Staff Member</th><th>Company</th><th>Birthday</th></tr></thead>
                        <tbody>
                            @foreach($upcomingBirthdays->take(6) as $bp)
                                <tr>
                                    <td><a href="{{ route('employees.show', $bp->id) }}" style="font-weight:600;">{{ $bp->full_name }}</a></td>
                                    <td>{{ $bp->primaryEmployment?->company?->code ?? '—' }}</td>
                                    <td class="tabular">
                                        <strong>{{ $bp->next_birthday_date->format('d M') }}</strong>
                                        @if($bp->days_until_birthday === 0)
                                            <span class="th-badge th-badge-warning" style="margin-left:4px;">Today</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <div class="th-card">
        <div class="th-card-header">
            <h3 class="th-card-title">Recent Messages</h3>
            <a href="{{ route('communications.index', ['tab' => 'direct']) }}" class="th-btn th-btn-secondary th-btn-sm">Delivery Log</a>
        </div>
        <div class="th-card-body" style="padding:0;">
            @if($recentDirectMessages->isEmpty() && $recentBroadcasts->isEmpty())
                <div class="th-empty">No messages sent yet.</div>
            @else
                <div class="th-table-wrap">
                    <table class="th-table">
                        <thead><tr><th>Recipient / Subject</th><th>Channel</th><th>Status</th><th>Date</th></tr></thead>
                        <tbody>
                            @foreach($recentDirectMessages->take(5) as $dm)
                                <tr>
                                    <td>
                                        <strong>{{ $dm->person?->full_name ?? $dm->recipient_address }}</strong>
                                        @if($dm->is_test)<span class="th-badge th-badge-info" style="font-size:10px;margin-left:4px;">Test</span>@endif
                                    </td>
                                    <td><span class="th-badge th-badge-neutral">{{ strtoupper($dm->channel) }}</span></td>
                                    <td>
                                        @php
                                            $sCls = match($dm->status) {
                                                'delivered', 'read' => 'th-badge-success',
                                                'submitted', 'sent' => 'th-badge-info',
                                                'failed' => 'th-badge-danger',
                                                default => 'th-badge-warning',
                                            };
                                        @endphp
                                        <span class="th-badge {{ $sCls }}">{{ ucfirst($dm->status) }}</span>
                                    </td>
                                    <td class="tabular th-text-muted">{{ $dm->created_at->format('d M H:i') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
