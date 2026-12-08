@extends('layouts.app')

@section('title', 'Group Dashboard')
@section('page_title', 'Group Management Dashboard')
@section('breadcrumbs')
    <span>Dashboard</span>
@endsection

@section('content')
<!-- Welcome Header & Date / Company Filter -->
<div class="th-card th-mb-3">
    <div class="th-card-body th-between">
        <div>
            <h2 style="font-size:21px;font-weight:700;color:var(--navy-900);">
                {{ $greeting }}, {{ explode(' ', $currentUser->name)[0] }}
            </h2>
            <p class="th-text-muted" style="margin:4px 0 0;font-size:13.5px;">
                Here's an overview of your workforce across {{ $activeCompany ? $activeCompany->name : 'all participating companies' }}.
            </p>
            <div class="th-cobrand-strip th-mt-2" style="font-size:10.5px;">
                <span>SOL-TAYLOR INVESTMENTS</span><span class="th-cobrand-sep">|</span>
                <span>MEAT CONNOISSEUR</span><span class="th-cobrand-sep">|</span>
                <span>WARE LOG</span>
            </div>
        </div>

        <div class="th-row">
            <div style="text-align:right;padding-right:10px;border-right:1px solid var(--border-subtle);">
                <div style="font-size:12px;font-weight:700;color:var(--navy-900);">{{ $today->format('l, d M Y') }}</div>
                <div class="th-text-muted" style="font-size:11.5px;">West Africa Time (WAT)</div>
            </div>
            @perm('employees.manage')
                <a href="{{ route('employees.create') }}" class="th-btn th-btn-primary">
                    <i data-lucide="user-plus"></i> Add Staff
                </a>
            @endperm
            @perm('communications.manage')
                <a href="{{ route('communications.create') }}" class="th-btn th-btn-secondary">
                    <i data-lucide="send"></i> New Announcement
                </a>
            @endperm
        </div>
    </div>
</div>

<!-- 4.2 Summary Metrics Cards (100% Live Database Queries) -->
<div class="th-grid th-grid-6 th-mb-3">
    <a href="{{ route('employees.index') }}" class="th-metric-card">
        <div class="th-metric-top">
            <span class="th-metric-label">Total Employees</span>
            <span class="th-metric-icon"><i data-lucide="users" style="width:16px;height:16px;"></i></span>
        </div>
        <div class="th-metric-value">{{ $metrics['totalEmployees'] }}</div>
        <div class="th-metric-meta">Unique central profiles</div>
    </a>

    <a href="{{ route('employees.index', ['employment_status' => 'active']) }}" class="th-metric-card">
        <div class="th-metric-top">
            <span class="th-metric-label">Active Employees</span>
            <span class="th-metric-icon" style="background:var(--success-bg);color:var(--success-text);"><i data-lucide="user-check" style="width:16px;height:16px;"></i></span>
        </div>
        <div class="th-metric-value">{{ $metrics['activeEmployees'] }}</div>
        <div class="th-metric-meta">Confirmed &amp; probation</div>
    </a>

    <a href="{{ route('hr.leave') }}" class="th-metric-card">
        <div class="th-metric-top">
            <span class="th-metric-label">On Leave</span>
            <span class="th-metric-icon" style="background:var(--info-bg);color:var(--info-text);"><i data-lucide="calendar-clock" style="width:16px;height:16px;"></i></span>
        </div>
        <div class="th-metric-value">{{ $metrics['onLeaveCount'] }}</div>
        <div class="th-metric-meta">Approved absence</div>
    </a>

    <a href="{{ route('celebrations.index') }}" class="th-metric-card">
        <div class="th-metric-top">
            <span class="th-metric-label">Upcoming Birthdays</span>
            <span class="th-metric-icon" style="background:var(--warning-bg);color:var(--warning-text);"><i data-lucide="cake" style="width:16px;height:16px;"></i></span>
        </div>
        <div class="th-metric-value">{{ $metrics['upcomingBirthdaysCount'] }}</div>
        <div class="th-metric-meta">Next 30 days</div>
    </a>

    <a href="{{ route('celebrations.approvals') }}" class="th-metric-card">
        <div class="th-metric-top">
            <span class="th-metric-label">Pending Approvals</span>
            <span class="th-metric-icon" style="background:var(--danger-bg);color:var(--danger-text);"><i data-lucide="clipboard-list" style="width:16px;height:16px;"></i></span>
        </div>
        <div class="th-metric-value">{{ $metrics['pendingApprovalsCount'] }}</div>
        <div class="th-metric-meta">Action required</div>
    </a>

    <a href="{{ route('communications.acknowledgements') }}" class="th-metric-card">
        <div class="th-metric-top">
            <span class="th-metric-label">Pending Ack.</span>
            <span class="th-metric-icon"><i data-lucide="file-check" style="width:16px;height:16px;"></i></span>
        </div>
        <div class="th-metric-value">{{ $metrics['pendingAcknowledgementsCount'] }}</div>
        <div class="th-metric-meta">Policy &amp; memo compliance</div>
    </a>
</div>

<!-- 4.3 Company Overview Cards -->
<div class="th-between th-mb-2">
    <div>
        <h3 style="font-size:15.5px;font-weight:700;">Participating Companies Overview</h3>
        <div class="th-text-muted">Independent brand identities under one central TEAMHUB system.</div>
    </div>
    @perm('companies.view')
        <a href="{{ route('companies.index') }}" class="th-btn th-btn-secondary th-btn-sm">Manage Companies</a>
    @endperm
</div>

<div class="th-grid th-grid-3 th-mb-3">
    @foreach($companies as $co)
        <div class="th-company-card">
            <div class="th-company-band" style="background:{{ $co->primary_color }};"></div>
            <div class="th-company-card-body">
                <div class="th-row" style="align-items:flex-start;margin-bottom:14px;">
                    <img src="{{ $co->logoUrl() }}" alt="{{ $co->name }}" style="width:44px;height:44px;border-radius:8px;flex-shrink:0;">
                    <div style="min-width:0;flex:1;">
                        <div style="font-weight:700;font-size:14.5px;color:var(--navy-900);">{{ $co->name }}</div>
                        <div class="th-text-muted" style="font-size:11.5px;">{{ $co->code }} · {{ $co->registration_number }}</div>
                    </div>
                </div>

                <div class="th-grid th-grid-2" style="gap:10px;margin-bottom:16px;background:var(--bg-subtle);padding:12px;border-radius:8px;">
                    <div>
                        <div class="th-text-muted" style="font-size:11px;">Active Staff</div>
                        <div class="tabular" style="font-size:19px;font-weight:700;color:{{ $co->primary_color }};">{{ $co->active_staff_count }}</div>
                    </div>
                    <div>
                        <div class="th-text-muted" style="font-size:11px;">Departments</div>
                        <div class="tabular" style="font-size:19px;font-weight:700;">{{ $co->department_count }}</div>
                    </div>
                    <div>
                        <div class="th-text-muted" style="font-size:11px;">Birthdays (30d)</div>
                        <div class="tabular" style="font-size:15px;font-weight:600;">{{ $co->upcoming_birthdays_count }}</div>
                    </div>
                    <div>
                        <div class="th-text-muted" style="font-size:11px;">Pending HR</div>
                        <div class="tabular" style="font-size:15px;font-weight:600;color:{{ $co->pending_hr_count > 0 ? '#B45309' : 'var(--text-primary)' }};">{{ $co->pending_hr_count }}</div>
                    </div>
                </div>

                <div style="margin-top:auto;" class="th-between">
                    <span class="th-badge th-badge-success">{{ ucfirst($co->status) }}</span>
                    <a href="{{ route('companies.show', $co->id) }}" class="th-btn th-btn-secondary th-btn-sm">
                        View Company <i data-lucide="arrow-right" style="width:13px;height:13px;"></i>
                    </a>
                </div>
            </div>
        </div>
    @endforeach
</div>

<!-- 4.5 Upcoming Celebrations & 4.6 Pending Actions -->
<div class="th-grid th-grid-sidebar th-mb-3">
    <!-- Upcoming Birthdays -->
    <div class="th-card">
        <div class="th-card-header">
            <div>
                <h3 class="th-card-title">Upcoming Birthdays &amp; Celebrations</h3>
                <div class="th-card-subtitle">All birthday greetings require management approval prior to WhatsApp/Email delivery.</div>
            </div>
            @perm('celebrations.view')
                <a href="{{ route('celebrations.approvals') }}" class="th-btn th-btn-primary th-btn-sm">Review Queue</a>
            @endperm
        </div>
        <div class="th-card-body" style="padding:0;">
            @if($upcomingBirthdays->isEmpty())
                <div class="th-empty">No upcoming birthdays in the next 30 days.</div>
            @else
                <div class="th-table-wrap">
                    <table class="th-table">
                        <thead>
                            <tr>
                                <th>Employee &amp; Company</th>
                                <th>Date</th>
                                <th>Status</th>
                                <th style="text-align:right;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($upcomingBirthdays as $cel)
                                <tr>
                                    <td>
                                        <div class="th-row" style="flex-wrap:nowrap;">
                                            @if($cel->person?->photoUrl())
                                                <img src="{{ $cel->person->photoUrl() }}" alt="{{ $cel->person->full_name }}" class="th-avatar">
                                            @else
                                                <div class="th-avatar">{{ $cel->person?->initials }}</div>
                                            @endif
                                            <div style="min-width:0;">
                                                <div style="font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $cel->person?->full_name }}</div>
                                                <div class="th-text-muted" style="font-size:11px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                                                    <strong>{{ $cel->company?->code }}</strong> · {{ $cel->person?->primaryEmployment?->department?->name ?? 'Staff' }}
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="tabular" style="white-space:nowrap;">
                                        <strong>{{ $cel->celebration_date->format('d M') }}</strong>
                                        @if($cel->celebration_date->isToday())
                                            <span class="th-badge th-badge-warning" style="margin-left:3px;font-size:10px;">Today</span>
                                        @endif
                                    </td>
                                    <td>
                                        @php
                                            $bClass = match($cel->approval_status) {
                                                'approved' => 'th-badge-success',
                                                'rejected' => 'th-badge-danger',
                                                'pending_approval' => 'th-badge-warning',
                                                default => 'th-badge-neutral',
                                            };
                                        @endphp
                                        <span class="th-badge {{ $bClass }}" style="font-size:11px;">{{ ucfirst(str_replace('_', ' ', $cel->approval_status)) }}</span>
                                    </td>
                                    <td style="text-align:right;">
                                        <a href="{{ route('celebrations.approvals') }}" class="th-btn th-btn-secondary th-btn-sm">Review</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <!-- Pending Actions Workflow List -->
    <div class="th-card">
        <div class="th-card-header">
            <div>
                <h3 class="th-card-title">Pending Actions</h3>
                <div class="th-card-subtitle">Direct links to live approval &amp; compliance workflows.</div>
            </div>
        </div>
        <div class="th-card-body th-stack" style="gap:10px;">
            <a href="{{ route('celebrations.approvals', ['status' => 'pending_approval']) }}" class="th-between" style="padding:10px 12px;border:1px solid var(--border-subtle);border-radius:8px;color:var(--text-primary);">
                <span><strong>Birthday Messages Awaiting Approval</strong><br><span class="th-text-muted">Require management sign-off</span></span>
                <span class="th-badge {{ $pendingBreakdown['birthdays'] > 0 ? 'th-badge-warning' : 'th-badge-success' }} tabular">{{ $pendingBreakdown['birthdays'] }}</span>
            </a>

            <a href="{{ route('hr.leave', ['status' => 'pending']) }}" class="th-between" style="padding:10px 12px;border:1px solid var(--border-subtle);border-radius:8px;color:var(--text-primary);">
                <span><strong>Leave Requests Awaiting Approval</strong><br><span class="th-text-muted">Manager / HR decision queue</span></span>
                <span class="th-badge {{ $pendingBreakdown['leaves'] > 0 ? 'th-badge-warning' : 'th-badge-success' }} tabular">{{ $pendingBreakdown['leaves'] }}</span>
            </a>

            <a href="{{ route('hr.training', ['status' => 'pending_review']) }}" class="th-between" style="padding:10px 12px;border:1px solid var(--border-subtle);border-radius:8px;color:var(--text-primary);">
                <span><strong>Training Records Awaiting Review</strong><br><span class="th-text-muted">Completion verification</span></span>
                <span class="th-badge {{ $pendingBreakdown['trainings'] > 0 ? 'th-badge-info' : 'th-badge-success' }} tabular">{{ $pendingBreakdown['trainings'] }}</span>
            </a>

            <a href="{{ route('communications.index', ['status' => 'pending_approval']) }}" class="th-between" style="padding:10px 12px;border:1px solid var(--border-subtle);border-radius:8px;color:var(--text-primary);">
                <span><strong>Announcements Pending Approval</strong><br><span class="th-text-muted">Scheduled &amp; draft campaigns</span></span>
                <span class="th-badge {{ $pendingBreakdown['messages'] > 0 ? 'th-badge-warning' : 'th-badge-success' }} tabular">{{ $pendingBreakdown['messages'] }}</span>
            </a>

            <a href="{{ route('communications.acknowledgements') }}" class="th-between" style="padding:10px 12px;border:1px solid var(--border-subtle);border-radius:8px;color:var(--text-primary);">
                <span><strong>Policy Acknowledgements Outstanding</strong><br><span class="th-text-muted">NDPA &amp; compliance tracking</span></span>
                <span class="th-badge {{ $pendingBreakdown['acknowledgements'] > 0 ? 'th-badge-danger' : 'th-badge-success' }} tabular">{{ $pendingBreakdown['acknowledgements'] }}</span>
            </a>

            <a href="{{ route('hr.documents', ['expiring' => 1]) }}" class="th-between" style="padding:10px 12px;border:1px solid var(--border-subtle);border-radius:8px;color:var(--text-primary);">
                <span><strong>Document Expiry Reminders (45d)</strong><br><span class="th-text-muted">Certificates &amp; compliance docs</span></span>
                <span class="th-badge {{ $pendingBreakdown['expiringDocuments'] > 0 ? 'th-badge-warning' : 'th-badge-success' }} tabular">{{ $pendingBreakdown['expiringDocuments'] }}</span>
            </a>
        </div>
    </div>
</div>

<!-- 4.4 Workforce Analytics (Real Chart.js Data from Database) -->
<div class="th-grid th-grid-2 th-mb-3">
    <div class="th-card">
        <div class="th-card-header">
            <h3 class="th-card-title">Employees by Company</h3>
            <span class="th-text-muted">Active assignments</span>
        </div>
        <div class="th-card-body"><div style="position:relative;height:240px;"><canvas id="chartByCompany"></canvas></div></div>
    </div>

    <div class="th-card">
        <div class="th-card-header">
            <h3 class="th-card-title">Employment Status Distribution</h3>
            <span class="th-text-muted">Live workforce state</span>
        </div>
        <div class="th-card-body"><div style="position:relative;height:240px;"><canvas id="chartByStatus"></canvas></div></div>
    </div>

    <div class="th-card">
        <div class="th-card-header">
            <h3 class="th-card-title">Top Departments by Headcount</h3>
            <span class="th-text-muted">Active employees</span>
        </div>
        <div class="th-card-body"><div style="position:relative;height:240px;"><canvas id="chartByDepartment"></canvas></div></div>
    </div>

    <div class="th-card">
        <div class="th-card-header">
            <h3 class="th-card-title">Workforce Joining Trends</h3>
            <span class="th-text-muted">Annual intake history</span>
        </div>
        <div class="th-card-body"><div style="position:relative;height:240px;"><canvas id="chartJoiningTrend"></canvas></div></div>
    </div>
</div>

<!-- Recent Staff Movements -->
<div class="th-card">
    <div class="th-card-header">
        <div>
            <h3 class="th-card-title">Recent Staff Movements</h3>
            <div class="th-card-subtitle">Hires, multi-company assignments, transfers, promotions, and exits.</div>
        </div>
        @perm('reports.view')
            <a href="{{ route('reports.index', ['type' => 'movements']) }}" class="th-btn th-btn-secondary th-btn-sm">Full Movement Report</a>
        @endperm
    </div>
    <div class="th-table-wrap">
        <table class="th-table">
            <thead>
                <tr>
                    <th>Effective Date</th>
                    <th>Employee</th>
                    <th>Movement</th>
                    <th>Destination Company / Dept</th>
                    <th>Role Title</th>
                </tr>
            </thead>
            <tbody>
                @forelse($recentMovements as $mv)
                    <tr>
                        <td class="tabular">{{ $mv->effective_date?->format('d M Y') }}</td>
                        <td>
                            <a href="{{ route('employees.show', $mv->person_id) }}" style="font-weight:600;">{{ $mv->person?->full_name }}</a>
                        </td>
                        <td><span class="th-badge th-badge-info">{{ ucfirst(str_replace('_', ' ', $mv->movement_type)) }}</span></td>
                        <td>{{ $mv->toCompany?->short_name ?? '—' }} @if($mv->toDepartment) · {{ $mv->toDepartment->name }} @endif</td>
                        <td>{{ $mv->new_job_title ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="th-empty">No staff movements recorded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const charts = @json($charts);
    const fontFamily = "'Inter', system-ui, sans-serif";

    new Chart(document.getElementById('chartByCompany'), {
        type: 'bar',
        data: {
            labels: charts.byCompany.labels,
            datasets: [{
                label: 'Active Assignments',
                data: charts.byCompany.values,
                backgroundColor: charts.byCompany.colors,
                borderRadius: 6,
                maxBarThickness: 54
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, ticks: { stepSize: 1, font: { family: fontFamily } }, grid: { color: '#E2E8F0' } },
                x: { ticks: { font: { family: fontFamily, weight: '600' } }, grid: { display: false } }
            }
        }
    });

    new Chart(document.getElementById('chartByStatus'), {
        type: 'doughnut',
        data: {
            labels: charts.byStatus.labels,
            datasets: [{
                data: charts.byStatus.values,
                backgroundColor: ['#1E4E8C', '#3B82F6', '#D97706', '#94A3B8', '#DC2626'],
                borderWidth: 2,
                borderColor: '#FFFFFF'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '62%',
            plugins: {
                legend: { position: 'right', labels: { boxWidth: 12, padding: 14, font: { family: fontFamily, size: 12 } } }
            }
        }
    });

    new Chart(document.getElementById('chartByDepartment'), {
        type: 'bar',
        data: {
            labels: charts.byDepartment.labels,
            datasets: [{
                label: 'Staff Count',
                data: charts.byDepartment.values,
                backgroundColor: '#1E4E8C',
                borderRadius: 5,
                maxBarThickness: 22
            }]
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                x: { beginAtZero: true, ticks: { stepSize: 1, font: { family: fontFamily } }, grid: { color: '#E2E8F0' } },
                y: { ticks: { font: { family: fontFamily, size: 11.5 } }, grid: { display: false } }
            }
        }
    });

    new Chart(document.getElementById('chartJoiningTrend'), {
        type: 'line',
        data: {
            labels: charts.joiningTrend.labels,
            datasets: [{
                label: 'New Appointments',
                data: charts.joiningTrend.values,
                borderColor: '#0F1F3D',
                backgroundColor: 'rgba(30, 78, 140, 0.10)',
                fill: true,
                tension: 0.25,
                pointBackgroundColor: '#1E4E8C',
                pointRadius: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, ticks: { stepSize: 1, font: { family: fontFamily } }, grid: { color: '#E2E8F0' } },
                x: { ticks: { font: { family: fontFamily } }, grid: { display: false } }
            }
        }
    });
});
</script>
@endpush
