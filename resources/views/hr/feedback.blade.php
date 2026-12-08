@extends('layouts.app')

@section('title', 'Employee Feedback')
@section('page_title', 'Employee Feedback & Welfare')
@section('breadcrumbs')
    <span>HR Management</span> <span>/</span> <span>Feedback</span>
@endsection

@section('content')
<div class="th-between th-mb-3">
    <div>
        <h2 style="font-size:18px;font-weight:700;">Structured Suggestions, Concerns &amp; Welfare Feedback</h2>
        <div class="th-text-muted">Confidential submissions are strictly hidden from users without authorised reviewer permission.</div>
    </div>
    <button type="button" class="th-btn th-btn-primary" data-modal-open="modal-feedback">
        <i data-lucide="message-square-plus"></i> Submit Feedback
    </button>
</div>

<div class="th-stack">
    @forelse($submissions as $fb)
        <div class="th-card">
            <div class="th-card-header">
                <div>
                    <div class="th-row" style="gap:8px;">
                        <strong style="font-size:15px;">{{ $fb->subject }}</strong>
                        <span class="th-badge th-badge-info">{{ ucfirst($fb->category) }}</span>
                        @if($fb->is_confidential)<span class="th-badge th-badge-danger">Confidential</span>@endif
                        @if($fb->is_anonymous)<span class="th-badge th-badge-neutral">Anonymous</span>@endif
                    </div>
                    <div class="th-text-muted th-mt-1">
                        {{ $fb->company?->name }} · Submitted by: {{ $fb->is_anonymous ? 'Anonymous Staff' : ($fb->person?->full_name ?? 'Staff') }} · {{ $fb->created_at->format('d M Y') }}
                    </div>
                </div>
                <span class="th-badge {{ $fb->status === 'resolved' || $fb->status === 'closed' ? 'th-badge-success' : 'th-badge-warning' }}">
                    {{ ucfirst(str_replace('_', ' ', $fb->status)) }}
                </span>
            </div>
            <div class="th-card-body">
                <p style="margin:0 0 12px;color:var(--text-secondary);">{{ $fb->message }}</p>
                @if($fb->resolution_notes)
                    <div class="th-alert th-alert-success" style="margin-bottom:12px;"><div><strong>HR Resolution:</strong> {{ $fb->resolution_notes }}</div></div>
                @endif
                @if(!$currentUser->isEmployeeOnly())
                    <form method="POST" action="{{ route('hr.feedback.update', $fb->id) }}" class="th-row" style="gap:10px;padding-top:10px;border-top:1px solid var(--border-subtle);">
                        @csrf @method('PUT')
                        <select name="status" class="th-select" style="max-width:170px;">
                            @foreach(['new','under_review','resolved','closed'] as $st)
                                <option value="{{ $st }}" {{ $fb->status === $st ? 'selected' : '' }}>{{ ucfirst(str_replace('_', ' ', $st)) }}</option>
                            @endforeach
                        </select>
                        <input type="text" name="resolution_notes" value="{{ $fb->resolution_notes }}" class="th-input" style="flex:1;" placeholder="Add reviewer resolution note...">
                        <button type="submit" class="th-btn th-btn-navy th-btn-sm">Update Case</button>
                    </form>
                @endif
            </div>
        </div>
    @empty
        <div class="th-card th-empty">No feedback submissions available within your permission scope.</div>
    @endforelse
</div>

<div class="th-modal-backdrop" id="modal-feedback">
    <div class="th-modal">
        <div class="th-modal-header"><h3 class="th-card-title">Submit Structured Feedback</h3><button type="button" class="th-btn th-btn-ghost th-btn-sm" data-modal-close>&times;</button></div>
        <div class="th-modal-body">
            <form method="POST" action="{{ route('hr.feedback.store') }}" class="th-stack">
                @csrf
                <div class="th-form-grid">
                    <div class="th-field">
                        <label class="th-label">Company *</label>
                        <select name="company_id" class="th-select" required>@foreach($companies as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select>
                    </div>
                    <div class="th-field">
                        <label class="th-label">Category *</label>
                        <select name="category" class="th-select">
                            <option value="suggestion">Suggestion</option>
                            <option value="welfare">Employee Welfare</option>
                            <option value="concern">Workplace Concern</option>
                            <option value="grievance">Formal Grievance</option>
                        </select>
                    </div>
                </div>
                <div class="th-field"><label class="th-label">Subject *</label><input type="text" name="subject" class="th-input" required></div>
                <div class="th-field"><label class="th-label">Details *</label><textarea name="message" class="th-textarea" rows="4" required></textarea></div>
                <div class="th-row" style="gap:18px;">
                    <label style="display:flex;align-items:center;gap:6px;font-size:13px;"><input type="checkbox" name="is_confidential" value="1"> Mark Confidential (HR Reviewers Only)</label>
                    <label style="display:flex;align-items:center;gap:6px;font-size:13px;"><input type="checkbox" name="is_anonymous" value="1"> Submit Anonymously</label>
                </div>
                <div class="th-row" style="justify-content:flex-end;"><button type="submit" class="th-btn th-btn-primary">Submit Feedback</button></div>
            </form>
        </div>
    </div>
</div>
@endsection
