@extends('layouts.app')

@section('title', 'More Modules')
@section('page_title', 'More Modules')
@section('breadcrumbs')
    <span>More</span>
@endsection

@section('content')
<div class="th-mb-3">
    <h2 style="font-size:18px;font-weight:700;">Secondary HR, Engagement &amp; Reporting Modules</h2>
    <div class="th-text-muted">All additional TEAMHUB tools organised cleanly away from daily Overview, Staff, and Messages operations.</div>
</div>

<div class="th-grid th-grid-3">
    @perm('celebrations.view')
        <a href="{{ route('celebrations.index') }}" class="th-metric-card">
            <div class="th-metric-top"><span class="th-card-title">Birthdays &amp; Approvals</span><span class="th-metric-icon"><i data-lucide="cake" style="width:16px;height:16px;"></i></span></div>
            <div class="th-text-muted">Manage upcoming staff birthdays, approval queue, and milestones.</div>
        </a>
        <a href="{{ route('celebrations.card-studio') }}" class="th-metric-card">
            <div class="th-metric-top"><span class="th-card-title">Greeting Card Studio</span><span class="th-metric-icon"><i data-lucide="palette" style="width:16px;height:16px;"></i></span></div>
            <div class="th-text-muted">Create branded corporate birthday cards for download.</div>
        </a>
    @endperm

    @perm('companies.view')
        <a href="{{ route('companies.index') }}" class="th-metric-card">
            <div class="th-metric-top"><span class="th-card-title">Companies &amp; Departments</span><span class="th-metric-icon"><i data-lucide="building-2" style="width:16px;height:16px;"></i></span></div>
            <div class="th-text-muted">Configure Sol-Taylor, Meat Connoisseur, WARE LOG, or add new companies.</div>
        </a>
    @endperm

    @perm('hr.leave')
        <a href="{{ route('hr.leave') }}" class="th-metric-card">
            <div class="th-metric-top"><span class="th-card-title">Leave Management</span><span class="th-metric-icon"><i data-lucide="calendar-clock" style="width:16px;height:16px;"></i></span></div>
            <div class="th-text-muted">Leave requests, approvals, and annual balances.</div>
        </a>
    @endperm

    @perm('hr.training')
        <a href="{{ route('hr.training') }}" class="th-metric-card">
            <div class="th-metric-top"><span class="th-card-title">Training &amp; Certificates</span><span class="th-metric-icon"><i data-lucide="graduation-cap" style="width:16px;height:16px;"></i></span></div>
            <div class="th-text-muted">Track assigned training programmes and certificate expiries.</div>
        </a>
    @endperm

    @perm('hr.documents')
        <a href="{{ route('hr.documents') }}" class="th-metric-card">
            <div class="th-metric-top"><span class="th-card-title">Staff Documents</span><span class="th-metric-icon"><i data-lucide="folder-lock" style="width:16px;height:16px;"></i></span></div>
            <div class="th-text-muted">Private encrypted document storage and expiry tracking.</div>
        </a>
    @endperm

    @perm('hr.recognition')
        <a href="{{ route('hr.recognition') }}" class="th-metric-card">
            <div class="th-metric-top"><span class="th-card-title">Employee Recognition</span><span class="th-metric-icon"><i data-lucide="award" style="width:16px;height:16px;"></i></span></div>
            <div class="th-text-muted">Staff nominations, awards, and PDF certificates.</div>
        </a>
    @endperm

    @perm('calendar.view')
        <a href="{{ route('calendar.index') }}" class="th-metric-card">
            <div class="th-metric-top"><span class="th-card-title">Group Calendar</span><span class="th-metric-icon"><i data-lucide="calendar-days" style="width:16px;height:16px;"></i></span></div>
            <div class="th-text-muted">Birthdays, anniversaries, leave, meetings, and public holidays.</div>
        </a>
    @endperm

    @perm('reports.view')
        <a href="{{ route('reports.index') }}" class="th-metric-card">
            <div class="th-metric-top"><span class="th-card-title">Reports &amp; Exports</span><span class="th-metric-icon"><i data-lucide="bar-chart-3" style="width:16px;height:16px;"></i></span></div>
            <div class="th-text-muted">Workforce, company, leave, and comms reports (PDF, Excel, CSV).</div>
        </a>
    @endperm

    @perm('hr.onboarding')
        <a href="{{ route('hr.onboarding') }}" class="th-metric-card">
            <div class="th-metric-top"><span class="th-card-title">Onboarding Checklists</span><span class="th-metric-icon"><i data-lucide="user-check" style="width:16px;height:16px;"></i></span></div>
            <div class="th-text-muted">Track new hire setup and orientation tasks.</div>
        </a>
    @endperm

    @perm('hr.performance')
        <a href="{{ route('hr.performance') }}" class="th-metric-card">
            <div class="th-metric-top"><span class="th-card-title">Performance Reviews</span><span class="th-metric-icon"><i data-lucide="target" style="width:16px;height:16px;"></i></span></div>
            <div class="th-text-muted">Appraisal cycles, ratings, and development plans.</div>
        </a>
    @endperm

    @perm('hr.feedback')
        <a href="{{ route('hr.feedback') }}" class="th-metric-card">
            <div class="th-metric-top"><span class="th-card-title">Employee Feedback</span><span class="th-metric-icon"><i data-lucide="message-square-heart" style="width:16px;height:16px;"></i></span></div>
            <div class="th-text-muted">Suggestions, welfare requests, and confidential submissions.</div>
        </a>
    @endperm

    @perm('hr.offboarding')
        <a href="{{ route('hr.offboarding') }}" class="th-metric-card">
            <div class="th-metric-top"><span class="th-card-title">Offboarding</span><span class="th-metric-icon"><i data-lucide="user-minus" style="width:16px;height:16px;"></i></span></div>
            <div class="th-text-muted">Exit clearance checklists and Labour Act s. 75 retention.</div>
        </a>
    @endperm

    @perm('communications.view')
        <a href="{{ route('communications.acknowledgements') }}" class="th-metric-card">
            <div class="th-metric-top"><span class="th-card-title">Policy Acknowledgements</span><span class="th-metric-icon"><i data-lucide="clipboard-check" style="width:16px;height:16px;"></i></span></div>
            <div class="th-text-muted">Track staff confirmation of mandatory notices.</div>
        </a>
    @endperm
</div>
@endsection
