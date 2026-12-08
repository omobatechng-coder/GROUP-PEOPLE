@extends('layouts.app')

@section('title', 'Group Calendar')
@section('page_title', 'Group Calendar & Events')
@section('breadcrumbs')
    <span>Calendar &amp; Events</span>
@endsection

@section('content')
<div class="th-between th-mb-3">
    <div class="th-row">
        <a href="{{ route('calendar.index', ['view' => $viewMode, 'month' => $currentMonth->copy()->subMonth()->format('Y-m')]) }}" class="th-btn th-btn-secondary th-btn-sm">&larr; Prev</a>
        <h2 style="font-size:18px;font-weight:700;min-width:160px;text-align:center;">{{ $currentMonth->format('F Y') }}</h2>
        <a href="{{ route('calendar.index', ['view' => $viewMode, 'month' => $currentMonth->copy()->addMonth()->format('Y-m')]) }}" class="th-btn th-btn-secondary th-btn-sm">Next &rarr;</a>
    </div>

    <div class="th-row">
        <div class="th-row" style="gap:4px;">
            <a href="{{ route('calendar.index', ['view' => 'month', 'month' => $currentMonth->format('Y-m')]) }}" class="th-btn {{ $viewMode === 'month' ? 'th-btn-navy' : 'th-btn-secondary' }} th-btn-sm">Month</a>
            <a href="{{ route('calendar.index', ['view' => 'week', 'month' => $currentMonth->format('Y-m')]) }}" class="th-btn {{ $viewMode === 'week' ? 'th-btn-navy' : 'th-btn-secondary' }} th-btn-sm">Week</a>
            <a href="{{ route('calendar.index', ['view' => 'list', 'month' => $currentMonth->format('Y-m')]) }}" class="th-btn {{ $viewMode === 'list' ? 'th-btn-navy' : 'th-btn-secondary' }} th-btn-sm">List</a>
        </div>
        @perm('calendar.manage')
            <button type="button" class="th-btn th-btn-primary th-btn-sm" data-modal-open="modal-add-event">
                <i data-lucide="plus"></i> Create Event
            </button>
        @endperm
    </div>
</div>

<!-- Category Legend & Filters -->
<div class="th-card th-mb-3">
    <div class="th-card-body th-between">
        <div class="th-row" style="gap:8px;font-size:11.5px;">
            <span class="th-cal-event th-ev-birthday" style="margin:0;">Birthdays</span>
            <span class="th-cal-event th-ev-anniversary" style="margin:0;">Work Anniversaries</span>
            <span class="th-cal-event th-ev-leave" style="margin:0;">Approved Leave</span>
            <span class="th-cal-event th-ev-training" style="margin:0;">Training</span>
            <span class="th-cal-event th-ev-holiday" style="margin:0;">Public Holidays</span>
            <span class="th-cal-event th-ev-meeting" style="margin:0;">Meetings &amp; Management</span>
        </div>
        <form method="GET" action="{{ route('calendar.index') }}" class="th-row" style="gap:8px;">
            <input type="hidden" name="view" value="{{ $viewMode }}">
            <input type="hidden" name="month" value="{{ $currentMonth->format('Y-m') }}">
            <select name="company_id" class="th-select" style="height:32px;min-height:32px;padding:4px 8px;width:auto;" onchange="this.form.submit()">
                <option value="">All Companies</option>
                @foreach($companies as $c)
                    <option value="{{ $c->id }}" {{ (string)request('company_id') === (string)$c->id ? 'selected' : '' }}>{{ $c->short_name }}</option>
                @endforeach
            </select>
        </form>
    </div>
</div>

@if($viewMode === 'list')
    <div class="th-card">
        <div class="th-table-wrap">
            <table class="th-table">
                <thead><tr><th>Date &amp; Time</th><th>Category</th><th>Event</th><th>Company</th><th>Location / Notes</th></tr></thead>
                <tbody>
                    @forelse($events->sortBy('date') as $ev)
                        <tr>
                            <td class="tabular"><strong>{{ \Carbon\Carbon::parse($ev['date'])->format('d M Y') }}</strong> · {{ $ev['time'] }}</td>
                            <td><span class="th-cal-event th-ev-{{ $ev['category'] }}" style="margin:0;display:inline-block;">{{ ucfirst($ev['category']) }}</span></td>
                            <td><strong>{{ $ev['title'] }}</strong></td>
                            <td>{{ $ev['company'] }}</td>
                            <td class="th-text-muted">{{ $ev['location'] ?? $ev['description'] ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="th-empty">No events in this period.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@else
    <div class="th-card" style="overflow:hidden;">
        <div class="th-cal-grid">
            @foreach(['Mon','Tue','Wed','Thu','Fri','Sat','Sun'] as $dow)
                <div class="th-cal-dow">{{ $dow }}</div>
            @endforeach

            @php $cursor = $rangeStart->copy(); @endphp
            @while($cursor->lte($rangeEnd))
                @php
                    $dKey = $cursor->format('Y-m-d');
                    $dayEvents = $eventsByDate->get($dKey, collect());
                    $isOtherMonth = $cursor->month !== $currentMonth->month && $viewMode === 'month';
                @endphp
                <div class="th-cal-cell {{ $isOtherMonth ? 'muted' : '' }} {{ $cursor->isToday() ? 'today' : '' }}">
                    <div class="tabular" style="font-size:12px;font-weight:{{ $cursor->isToday() ? '800' : '600' }};color:{{ $cursor->isToday() ? 'var(--brand-blue)' : 'inherit' }};">
                        {{ $cursor->format('j') }}
                    </div>
                    @foreach($dayEvents->take(4) as $ev)
                        <span class="th-cal-event th-ev-{{ $ev['category'] }}" title="{{ $ev['title'] }} ({{ $ev['company'] }})">
                            {{ $ev['title'] }}
                        </span>
                    @endforeach
                    @if($dayEvents->count() > 4)
                        <div class="th-text-muted" style="font-size:10.5px;margin-top:3px;">+{{ $dayEvents->count() - 4 }} more</div>
                    @endif
                </div>
                @php $cursor->addDay(); @endphp
            @endwhile
        </div>
    </div>
@endif

@perm('calendar.manage')
<div class="th-modal-backdrop" id="modal-add-event">
    <div class="th-modal">
        <div class="th-modal-header"><h3 class="th-card-title">Create Group / Company Event</h3><button type="button" class="th-btn th-btn-ghost th-btn-sm" data-modal-close>&times;</button></div>
        <div class="th-modal-body">
            <form method="POST" action="{{ route('calendar.store') }}" class="th-stack">
                @csrf
                <div class="th-field"><label class="th-label">Event Title *</label><input type="text" name="title" class="th-input" required></div>
                <div class="th-form-grid">
                    <div class="th-field">
                        <label class="th-label">Category *</label>
                        <select name="category" class="th-select">
                            <option value="meeting">Company Meeting</option>
                            <option value="training">Training</option>
                            <option value="management">Management Event</option>
                            <option value="celebration">Employee Celebration</option>
                            <option value="holiday">Public Holiday</option>
                        </select>
                    </div>
                    <div class="th-field">
                        <label class="th-label">Company (Optional — blank = All)</label>
                        <select name="company_id" class="th-select">
                            <option value="">All Companies</option>
                            @foreach($companies as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="th-field"><label class="th-label">Start Date &amp; Time *</label><input type="datetime-local" name="start_at" class="th-input" required></div>
                    <div class="th-field"><label class="th-label">End Date &amp; Time</label><input type="datetime-local" name="end_at" class="th-input"></div>
                </div>
                <div class="th-field"><label class="th-label">Location</label><input type="text" name="location" class="th-input" placeholder="Boardroom / Virtual Link"></div>
                <div class="th-field"><label class="th-label">Description</label><textarea name="description" class="th-textarea" rows="2"></textarea></div>
                <div class="th-row" style="justify-content:flex-end;"><button type="submit" class="th-btn th-btn-primary">Save Event</button></div>
            </form>
        </div>
    </div>
</div>
@endperm
@endsection
