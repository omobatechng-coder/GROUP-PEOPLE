@extends('layouts.app')

@section('title', 'Birthday & Celebration Centre')
@section('page_title', 'Birthday & Celebration Centre')
@section('breadcrumbs')
    <span>Celebrations</span>
@endsection

@section('content')
<div class="th-between th-mb-3">
    <div>
        <h2 style="font-size:18px;font-weight:700;">Staff Birthdays &amp; Corporate Milestones</h2>
        <div class="th-text-muted">Every birthday greeting is auto-drafted from central staff records and strictly requires management approval prior to sending.</div>
    </div>
    <div class="th-row">
        <a href="{{ route('celebrations.card-studio') }}" class="th-btn th-btn-secondary">
            <i data-lucide="palette"></i> Greeting Card Studio
        </a>
        <a href="{{ route('celebrations.approvals') }}" class="th-btn th-btn-navy">
            <i data-lucide="badge-check"></i> Approval Queue ({{ $counts['pending'] }})
        </a>
        @perm('celebrations.manage')
            <form method="POST" action="{{ route('celebrations.generate-drafts') }}">
                @csrf
                <button type="submit" class="th-btn th-btn-secondary"><i data-lucide="refresh-cw"></i> Scan Birthdays</button>
            </form>
            <button type="button" class="th-btn th-btn-primary" data-modal-open="modal-new-celebration">
                <i data-lucide="plus"></i> New Celebration
            </button>
        @endperm
    </div>
</div>

<!-- 7.1 Overview Metrics -->
<div class="th-grid th-grid-6 th-mb-3">
    <div class="th-metric-card">
        <div class="th-metric-label">Today's Birthdays</div>
        <div class="th-metric-value" style="color:var(--brand-blue);">{{ $counts['today'] }}</div>
        <div class="th-metric-meta">{{ now('Africa/Lagos')->format('d M Y') }}</div>
    </div>
    <div class="th-metric-card">
        <div class="th-metric-label">This Week</div>
        <div class="th-metric-value">{{ $counts['week'] }}</div>
        <div class="th-metric-meta">Next 7 days</div>
    </div>
    <div class="th-metric-card">
        <div class="th-metric-label">This Month</div>
        <div class="th-metric-value">{{ $counts['month'] }}</div>
        <div class="th-metric-meta">Next 31 days</div>
    </div>
    <div class="th-metric-card">
        <div class="th-metric-label">Awaiting Approval</div>
        <div class="th-metric-value" style="color:#B45309;">{{ $counts['pending'] }}</div>
        <div class="th-metric-meta">Blocked until approved</div>
    </div>
    <div class="th-metric-card">
        <div class="th-metric-label">Approved &amp; Scheduled</div>
        <div class="th-metric-value" style="color:#065F46;">{{ $counts['scheduled'] }}</div>
        <div class="th-metric-meta">Ready for dispatch</div>
    </div>
    <div class="th-metric-card">
        <div class="th-metric-label">Delivered / Failed</div>
        <div class="th-metric-value">{{ $counts['delivered'] }} / {{ $counts['failed'] }}</div>
        <div class="th-metric-meta">WhatsApp &amp; Email</div>
    </div>
</div>

<!-- Today & Upcoming Birthday Cards -->
<div class="th-card th-mb-3">
    <div class="th-card-header">
        <div>
            <h3 class="th-card-title">Upcoming Birthday Celebrants</h3>
            <div class="th-card-subtitle">Using each employee's single central profile and assigned company branding.</div>
        </div>
    </div>
    <div class="th-card-body">
        @if($allBirthdays->isEmpty())
            <div class="th-empty">No upcoming birthdays drafted yet. Click "Scan Birthdays" to generate drafts.</div>
        @else
            <div class="th-grid th-grid-3">
                @foreach($allBirthdays as $cel)
                    <div class="th-company-card">
                        <div class="th-company-band" style="background:{{ $cel->company?->primary_color ?? '#1E4E8C' }};"></div>
                        <div class="th-company-card-body">
                            <div class="th-row" style="gap:12px;margin-bottom:12px;">
                                @if($cel->person?->photoUrl())
                                    <img src="{{ $cel->person->photoUrl() }}" alt="{{ $cel->person->full_name }}" class="th-avatar th-avatar-lg">
                                @else
                                    <div class="th-avatar th-avatar-lg">{{ $cel->person?->initials }}</div>
                                @endif
                                <div style="min-width:0;flex:1;">
                                    <div style="font-weight:700;font-size:15px;">{{ $cel->person?->full_name }}</div>
                                    <div class="th-text-muted">{{ $cel->company?->short_name }}</div>
                                    <div class="th-row th-mt-1" style="gap:6px;">
                                        <span class="th-badge {{ $cel->celebration_date->isToday() ? 'th-badge-warning' : 'th-badge-info' }}">
                                            {{ $cel->celebration_date->isToday() ? 'Today · ' : '' }}{{ $cel->celebration_date->format('d M Y') }}
                                        </span>
                                    </div>
                                </div>
                                <img src="{{ $cel->company?->logoUrl() }}" alt="{{ $cel->company?->short_name }}" style="width:30px;height:30px;border-radius:6px;">
                            </div>

                            <div style="font-size:12.5px;color:var(--text-secondary);background:var(--bg-subtle);padding:10px;border-radius:6px;margin-bottom:12px;line-height:1.5;">
                                {{ \Illuminate\Support\Str::limit($cel->message_body, 145) }}
                            </div>

                            <div class="th-between" style="margin-top:auto;">
                                <span class="th-badge {{ $cel->approval_status === 'approved' ? 'th-badge-success' : ($cel->approval_status === 'rejected' ? 'th-badge-danger' : 'th-badge-warning') }}">
                                    {{ ucfirst(str_replace('_', ' ', $cel->approval_status)) }}
                                </span>
                                <div class="th-row" style="gap:6px;">
                                    <a href="{{ route('celebrations.card-studio', ['celebration_id' => $cel->id]) }}" class="th-btn th-btn-secondary th-btn-sm">Card</a>
                                    <a href="{{ route('celebrations.approvals') }}" class="th-btn th-btn-primary th-btn-sm">Review</a>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>

<!-- 7.4 Other Corporate Celebrations -->
<div class="th-card">
    <div class="th-card-header">
        <div>
            <h3 class="th-card-title">Work Anniversaries, Promotions, New Hires &amp; Milestones</h3>
            <div class="th-card-subtitle">Corporate recognition events across Sol-Taylor Investments, Meat Connoisseur Nigeria, and WARE LOG CO LTD.</div>
        </div>
    </div>
    <div class="th-table-wrap">
        <table class="th-table">
            <thead>
                <tr>
                    <th>Employee</th>
                    <th>Milestone Type</th>
                    <th>Company</th>
                    <th>Date</th>
                    <th>Title</th>
                    <th>Approval Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($otherCelebrations as $oc)
                    <tr>
                        <td><strong>{{ $oc->person?->full_name }}</strong></td>
                        <td><span class="th-badge th-badge-info">{{ ucfirst(str_replace('_', ' ', $oc->type)) }}</span></td>
                        <td>{{ $oc->company?->short_name }}</td>
                        <td class="tabular">{{ $oc->celebration_date->format('d M Y') }}</td>
                        <td>{{ $oc->title }}</td>
                        <td><span class="th-badge {{ $oc->approval_status === 'approved' ? 'th-badge-success' : 'th-badge-warning' }}">{{ ucfirst(str_replace('_', ' ', $oc->approval_status)) }}</span></td>
                        <td><a href="{{ route('celebrations.card-studio', ['celebration_id' => $oc->id]) }}" class="th-btn th-btn-secondary th-btn-sm">Design Card</a></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="th-empty">No other milestone celebrations recorded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Modal: Create Milestone Celebration -->
@perm('celebrations.manage')
<div class="th-modal-backdrop" id="modal-new-celebration">
    <div class="th-modal">
        <div class="th-modal-header">
            <h3 class="th-card-title">Draft New Staff Celebration</h3>
            <button type="button" class="th-btn th-btn-ghost th-btn-sm" data-modal-close>&times;</button>
        </div>
        <div class="th-modal-body">
            <form method="POST" action="{{ route('celebrations.store') }}" class="th-stack">
                @csrf
                <div class="th-form-grid">
                    <div class="th-field">
                        <label class="th-label">Employee *</label>
                        <select name="person_id" class="th-select" required>
                            @foreach($people as $p)<option value="{{ $p->id }}">{{ $p->full_name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="th-field">
                        <label class="th-label">Company Branding *</label>
                        <select name="company_id" class="th-select" required>
                            @foreach($companies as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="th-field">
                        <label class="th-label">Celebration Type *</label>
                        <select name="type" class="th-select" required>
                            <option value="work_anniversary">Work Anniversary</option>
                            <option value="promotion">Promotion</option>
                            <option value="new_hire">New Employee Welcome</option>
                            <option value="retirement">Retirement</option>
                            <option value="recognition">Employee Recognition</option>
                            <option value="achievement">Professional Achievement</option>
                            <option value="farewell">Farewell Celebration</option>
                            <option value="birthday">Birthday</option>
                        </select>
                    </div>
                    <div class="th-field">
                        <label class="th-label">Celebration Date *</label>
                        <input type="date" name="celebration_date" value="{{ now()->toDateString() }}" class="th-input" required>
                    </div>
                </div>
                <div class="th-field">
                    <label class="th-label">Headline / Title *</label>
                    <input type="text" name="title" class="th-input" required placeholder="e.g. Congratulations on Your 5-Year Work Anniversary!">
                </div>
                <div class="th-field">
                    <label class="th-label">Personalised Corporate Greeting *</label>
                    <textarea name="message_body" class="th-textarea" rows="4" required></textarea>
                </div>
                <div class="th-row" style="justify-content:flex-end;">
                    <button type="button" class="th-btn th-btn-secondary" data-modal-close>Cancel</button>
                    <button type="submit" class="th-btn th-btn-primary">Submit for Management Approval</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endperm
@endsection
