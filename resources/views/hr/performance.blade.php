@extends('layouts.app')

@section('title', 'Performance Management')
@section('page_title', 'Performance Management')
@section('breadcrumbs')
    <span>HR Management</span> <span>/</span> <span>Performance</span>
@endsection

@section('content')
<div class="th-between th-mb-3">
    <div>
        <h2 style="font-size:18px;font-weight:700;">Appraisal Cycles, Objectives &amp; Reviews</h2>
        <div class="th-text-muted">Structured performance evaluations, manager ratings, and employee development plans.</div>
    </div>
    <div class="th-row">
        <button type="button" class="th-btn th-btn-secondary" data-modal-open="modal-new-cycle">New Cycle</button>
        <button type="button" class="th-btn th-btn-primary" data-modal-open="modal-new-review">Record Appraisal</button>
    </div>
</div>

<!-- Cycles -->
<div class="th-grid th-grid-3 th-mb-3">
    @foreach($cycles as $cyc)
        <div class="th-card">
            <div class="th-card-body">
                <div class="th-between">
                    <strong>{{ $cyc->name }}</strong>
                    <span class="th-badge {{ $cyc->status === 'active' ? 'th-badge-success' : 'th-badge-neutral' }}">{{ ucfirst($cyc->status) }}</span>
                </div>
                <div class="th-text-muted th-mt-1">{{ $cyc->company?->short_name ?? 'All Companies' }} · {{ $cyc->start_date->format('d M Y') }} – {{ $cyc->end_date->format('d M Y') }}</div>
            </div>
        </div>
    @endforeach
</div>

<!-- Reviews Table -->
<div class="th-card">
    <div class="th-card-header"><h3 class="th-card-title">Employee Performance Appraisals</h3></div>
    <div class="th-table-wrap">
        <table class="th-table">
            <thead>
                <tr>
                    <th>Employee</th>
                    <th>Company</th>
                    <th>Cycle</th>
                    <th>Rating</th>
                    <th>Manager Assessment &amp; Development Plan</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($reviews as $rev)
                    <tr>
                        <td><strong>{{ $rev->person?->full_name }}</strong><div class="th-text-muted">Reviewer: {{ $rev->reviewer?->name ?? '—' }}</div></td>
                        <td>{{ $rev->company?->short_name }}</td>
                        <td>{{ $rev->cycle?->name }}</td>
                        <td class="tabular"><strong style="font-size:16px;color:var(--brand-blue);">{{ $rev->rating }}</strong> / 5.0</td>
                        <td style="max-width:340px;">
                            <div>{{ $rev->manager_assessment }}</div>
                            @if($rev->development_plan)<div class="th-text-muted th-mt-1"><strong>Plan:</strong> {{ $rev->development_plan }}</div>@endif
                        </td>
                        <td><span class="th-badge {{ $rev->status === 'completed' ? 'th-badge-success' : 'th-badge-info' }}">{{ ucfirst($rev->status) }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="th-empty">No performance reviews recorded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div style="padding:12px 20px;">{{ $reviews->links() }}</div>
</div>

<!-- Modal: New Cycle -->
<div class="th-modal-backdrop" id="modal-new-cycle">
    <div class="th-modal">
        <div class="th-modal-header"><h3 class="th-card-title">Create Performance Cycle</h3><button type="button" class="th-btn th-btn-ghost th-btn-sm" data-modal-close>&times;</button></div>
        <div class="th-modal-body">
            <form method="POST" action="{{ route('hr.performance.cycles.store') }}" class="th-stack">
                @csrf
                <div class="th-field"><label class="th-label">Cycle Name *</label><input type="text" name="name" class="th-input" required placeholder="e.g. H1 2027 Mid-Year Review"></div>
                <div class="th-field"><label class="th-label">Scope Company (Optional)</label><select name="company_id" class="th-select"><option value="">All Companies</option>@foreach($companies as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
                <div class="th-form-grid">
                    <div class="th-field"><label class="th-label">Start Date *</label><input type="date" name="start_date" class="th-input" required></div>
                    <div class="th-field"><label class="th-label">End Date *</label><input type="date" name="end_date" class="th-input" required></div>
                </div>
                <div class="th-row" style="justify-content:flex-end;"><button type="submit" class="th-btn th-btn-primary">Create Cycle</button></div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: New Review -->
<div class="th-modal-backdrop" id="modal-new-review">
    <div class="th-modal">
        <div class="th-modal-header"><h3 class="th-card-title">Record Performance Appraisal</h3><button type="button" class="th-btn th-btn-ghost th-btn-sm" data-modal-close>&times;</button></div>
        <div class="th-modal-body">
            <form method="POST" action="{{ route('hr.performance.reviews.store') }}" class="th-stack">
                @csrf
                <div class="th-form-grid">
                    <div class="th-field">
                        <label class="th-label">Cycle *</label>
                        <select name="cycle_id" class="th-select" required>
                            @foreach($cycles as $cyc)<option value="{{ $cyc->id }}">{{ $cyc->name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="th-field">
                        <label class="th-label">Employee *</label>
                        <select name="employment_id" class="th-select" required>
                            @foreach($employments as $emp)<option value="{{ $emp->id }}">{{ $emp->person?->full_name }} ({{ $emp->company?->short_name }})</option>@endforeach
                        </select>
                    </div>
                    <div class="th-field">
                        <label class="th-label">Overall Rating (1.0 – 5.0) *</label>
                        <input type="number" step="0.1" min="1" max="5" name="rating" value="4.2" class="th-input" required>
                    </div>
                    <div class="th-field">
                        <label class="th-label">Status *</label>
                        <select name="status" class="th-select">
                            <option value="submitted">Submitted</option>
                            <option value="completed">Completed</option>
                            <option value="draft">Draft</option>
                        </select>
                    </div>
                </div>
                <div class="th-field"><label class="th-label">Key Objectives (one per line)</label><textarea name="objectives_text" class="th-textarea" rows="2"></textarea></div>
                <div class="th-field"><label class="th-label">Manager Assessment *</label><textarea name="manager_assessment" class="th-textarea" rows="3" required></textarea></div>
                <div class="th-field"><label class="th-label">Development Plan</label><textarea name="development_plan" class="th-textarea" rows="2"></textarea></div>
                <div class="th-row" style="justify-content:flex-end;"><button type="submit" class="th-btn th-btn-primary">Save Review</button></div>
            </form>
        </div>
    </div>
</div>
@endsection
