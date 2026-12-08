@extends('layouts.app')

@section('title', 'Training & Certifications')
@section('page_title', 'Training & Certification Management')
@section('breadcrumbs')
    <span>HR Management</span> <span>/</span> <span>Training</span>
@endsection

@section('content')
<div class="th-between th-mb-3">
    <div>
        <h2 style="font-size:18px;font-weight:700;">Staff Training Programmes &amp; Certificate Renewals</h2>
        <div class="th-text-muted">Track mandatory compliance training, HSE/ISO certifications, and upcoming renewal dates.</div>
    </div>
    <button type="button" class="th-btn th-btn-primary" data-modal-open="modal-new-training">
        <i data-lucide="plus"></i> Assign Training
    </button>
</div>

<div class="th-grid th-grid-4 th-mb-3">
    <div class="th-metric-card"><div class="th-metric-label">Assigned / In Progress</div><div class="th-metric-value">{{ $stats['assigned'] }}</div></div>
    <div class="th-metric-card"><div class="th-metric-label">Awaiting Review</div><div class="th-metric-value" style="color:#B45309;">{{ $stats['pending_review'] }}</div></div>
    <div class="th-metric-card"><div class="th-metric-label">Overdue</div><div class="th-metric-value" style="color:#B91C1C;">{{ $stats['overdue'] }}</div></div>
    <div class="th-metric-card"><div class="th-metric-label">Expiring Certificates (45d)</div><div class="th-metric-value" style="color:#1E40AF;">{{ $stats['expiring_certs'] }}</div></div>
</div>

<div class="th-card">
    <div class="th-card-header">
        <h3 class="th-card-title">Training Records</h3>
        <div class="th-row">
            <a href="{{ route('hr.training') }}" class="th-btn {{ !request('status') ? 'th-btn-navy' : 'th-btn-secondary' }} th-btn-sm">All</a>
            <a href="{{ route('hr.training', ['status' => 'pending_review']) }}" class="th-btn {{ request('status') === 'pending_review' ? 'th-btn-navy' : 'th-btn-secondary' }} th-btn-sm">Pending Review</a>
            <a href="{{ route('hr.training', ['status' => 'overdue']) }}" class="th-btn {{ request('status') === 'overdue' ? 'th-btn-navy' : 'th-btn-secondary' }} th-btn-sm">Overdue</a>
            <a href="{{ route('hr.training', ['status' => 'completed']) }}" class="th-btn {{ request('status') === 'completed' ? 'th-btn-navy' : 'th-btn-secondary' }} th-btn-sm">Completed</a>
        </div>
    </div>
    <div class="th-table-wrap">
        <table class="th-table">
            <thead>
                <tr>
                    <th>Employee</th>
                    <th>Company</th>
                    <th>Programme &amp; Provider</th>
                    <th>Due Date</th>
                    <th>Cert Expiry</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($records as $tr)
                    <tr>
                        <td><strong>{{ $tr->person?->full_name }}</strong></td>
                        <td>{{ $tr->company?->short_name }}</td>
                        <td>
                            <strong>{{ $tr->title }}</strong>
                            <div class="th-text-muted">{{ $tr->provider ?? 'Internal' }} · {{ $tr->category }} @if($tr->score) · Score: {{ $tr->score }} @endif</div>
                        </td>
                        <td class="tabular">{{ $tr->due_date?->format('d M Y') ?? '—' }}</td>
                        <td class="tabular">{{ $tr->certificate_expiry_date?->format('d M Y') ?? 'N/A' }}</td>
                        <td>
                            <span class="th-badge {{ $tr->status === 'completed' ? 'th-badge-success' : ($tr->status === 'overdue' ? 'th-badge-danger' : 'th-badge-warning') }}">
                                {{ ucfirst(str_replace('_', ' ', $tr->status)) }}
                            </span>
                        </td>
                        <td>
                            @if($tr->status !== 'completed')
                                <form method="POST" action="{{ route('hr.training.complete', $tr->id) }}">
                                    @csrf
                                    <button type="submit" class="th-btn th-btn-success th-btn-sm">Verify Complete</button>
                                </form>
                            @else
                                <span class="th-text-muted">Verified</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="th-empty">No training records found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div style="padding:12px 20px;">{{ $records->links() }}</div>
</div>

<div class="th-modal-backdrop" id="modal-new-training">
    <div class="th-modal">
        <div class="th-modal-header">
            <h3 class="th-card-title">Assign Training / Upload Certificate</h3>
            <button type="button" class="th-btn th-btn-ghost th-btn-sm" data-modal-close>&times;</button>
        </div>
        <div class="th-modal-body">
            <form method="POST" action="{{ route('hr.training.store') }}" enctype="multipart/form-data" class="th-stack">
                @csrf
                <div class="th-form-grid">
                    <div class="th-field">
                        <label class="th-label">Employee *</label>
                        <select name="person_id" class="th-select" required>
                            @foreach($people as $p)<option value="{{ $p->id }}">{{ $p->full_name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="th-field">
                        <label class="th-label">Company *</label>
                        <select name="company_id" class="th-select" required>
                            @foreach($companies as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
                        </select>
                    </div>
                </div>
                <div class="th-field">
                    <label class="th-label">Training Programme Title *</label>
                    <input type="text" name="title" class="th-input" required>
                </div>
                <div class="th-form-grid">
                    <div class="th-field">
                        <label class="th-label">Provider</label>
                        <input type="text" name="provider" class="th-input">
                    </div>
                    <div class="th-field">
                        <label class="th-label">Category *</label>
                        <input type="text" name="category" value="Compliance" class="th-input" required>
                    </div>
                    <div class="th-field">
                        <label class="th-label">Due Date</label>
                        <input type="date" name="due_date" class="th-input">
                    </div>
                    <div class="th-field">
                        <label class="th-label">Certificate Expiry Date</label>
                        <input type="date" name="certificate_expiry_date" class="th-input">
                    </div>
                    <div class="th-field">
                        <label class="th-label">Status *</label>
                        <select name="status" class="th-select">
                            <option value="assigned">Assigned</option>
                            <option value="in_progress">In Progress</option>
                            <option value="pending_review">Pending Review</option>
                            <option value="completed">Completed</option>
                        </select>
                    </div>
                    <div class="th-field">
                        <label class="th-label">Upload Certificate (Private)</label>
                        <input type="file" name="certificate" class="th-input" accept=".pdf,.png,.jpg,.jpeg">
                    </div>
                </div>
                <div class="th-row" style="justify-content:flex-end;">
                    <button type="button" class="th-btn th-btn-secondary" data-modal-close>Cancel</button>
                    <button type="submit" class="th-btn th-btn-primary">Save Training Record</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
