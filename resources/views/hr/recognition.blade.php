@extends('layouts.app')

@section('title', 'Employee Recognition')
@section('page_title', 'Employee Recognition Centre')
@section('breadcrumbs')
    <span>HR Management</span> <span>/</span> <span>Recognition</span>
@endsection

@section('content')
<div class="th-between th-mb-3">
    <div>
        <h2 style="font-size:18px;font-weight:700;">Nominations, Awards &amp; Corporate Certificates</h2>
        <div class="th-text-muted">Recognise outstanding staff across all three companies and generate official PDF award certificates.</div>
    </div>
    <button type="button" class="th-btn th-btn-primary" data-modal-open="modal-nominate">
        <i data-lucide="award"></i> Nominate Employee
    </button>
</div>

<div class="th-grid th-grid-2">
    @forelse($recognitions as $rec)
        <div class="th-company-card">
            <div class="th-company-band" style="background:{{ $rec->company?->primary_color ?? '#1E4E8C' }};"></div>
            <div class="th-company-card-body">
                <div class="th-between th-mb-2">
                    <span class="th-badge th-badge-info">{{ ucfirst(str_replace('_', ' ', $rec->category)) }}</span>
                    <span class="th-badge {{ $rec->approval_status === 'approved' ? 'th-badge-success' : 'th-badge-warning' }}">
                        {{ ucfirst($rec->approval_status) }}
                    </span>
                </div>
                <h3 style="font-size:16px;font-weight:700;color:var(--navy-900);">{{ $rec->title }}</h3>
                <div class="th-text-muted th-mt-1">
                    Recipient: <strong>{{ $rec->person?->full_name }}</strong> · {{ $rec->company?->name }}
                </div>
                <p style="font-size:13.5px;color:var(--text-secondary);margin:10px 0 14px;line-height:1.55;">{{ $rec->description }}</p>

                <div class="th-between" style="margin-top:auto;padding-top:12px;border-top:1px solid var(--border-subtle);">
                    <span class="th-text-muted" style="font-size:11.5px;">Cert: <code>{{ $rec->certificate_code }}</code></span>
                    <div class="th-row" style="gap:6px;">
                        @if($rec->approval_status === 'pending')
                            <form method="POST" action="{{ route('hr.recognition.approve', $rec->id) }}">
                                @csrf
                                <button type="submit" class="th-btn th-btn-success th-btn-sm">Approve Award</button>
                            </form>
                        @else
                            <a href="{{ route('hr.recognition.certificate', $rec->id) }}" class="th-btn th-btn-navy th-btn-sm">
                                <i data-lucide="file-down"></i> Download Certificate PDF
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @empty
        <div class="th-card th-empty" style="grid-column:1/-1;">No employee recognitions yet.</div>
    @endforelse
</div>

<div class="th-modal-backdrop" id="modal-nominate">
    <div class="th-modal">
        <div class="th-modal-header"><h3 class="th-card-title">Nominate Staff Member for Recognition</h3><button type="button" class="th-btn th-btn-ghost th-btn-sm" data-modal-close>&times;</button></div>
        <div class="th-modal-body">
            <form method="POST" action="{{ route('hr.recognition.store') }}" class="th-stack">
                @csrf
                <div class="th-form-grid">
                    <div class="th-field">
                        <label class="th-label">Employee *</label>
                        <select name="person_id" class="th-select" required>@foreach($people as $p)<option value="{{ $p->id }}">{{ $p->full_name }}</option>@endforeach</select>
                    </div>
                    <div class="th-field">
                        <label class="th-label">Company *</label>
                        <select name="company_id" class="th-select" required>@foreach($companies as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select>
                    </div>
                    <div class="th-field">
                        <label class="th-label">Category *</label>
                        <select name="category" class="th-select">
                            <option value="excellence">Operational Excellence</option>
                            <option value="teamwork">Teamwork &amp; Collaboration</option>
                            <option value="innovation">Innovation</option>
                            <option value="leadership">Leadership</option>
                            <option value="customer_service">Customer Service</option>
                            <option value="safety">Safety &amp; Compliance</option>
                            <option value="long_service">Long Service</option>
                        </select>
                    </div>
                    <div class="th-field">
                        <label class="th-label">Award Date</label>
                        <input type="date" name="award_date" value="{{ now()->toDateString() }}" class="th-input">
                    </div>
                </div>
                <div class="th-field"><label class="th-label">Award Title *</label><input type="text" name="title" class="th-input" required></div>
                <div class="th-field"><label class="th-label">Nomination Citation *</label><textarea name="description" class="th-textarea" rows="3" required></textarea></div>
                <div class="th-row" style="justify-content:flex-end;"><button type="submit" class="th-btn th-btn-primary">Submit Nomination</button></div>
            </form>
        </div>
    </div>
</div>
@endsection
