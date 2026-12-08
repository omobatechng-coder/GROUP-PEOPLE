@extends('layouts.app')

@section('title', 'Offboarding & Retention')
@section('page_title', 'Employee Offboarding & Labour Act Retention')
@section('breadcrumbs')
    <span>HR Management</span> <span>/</span> <span>Offboarding</span>
@endsection

@section('content')
<div class="th-between th-mb-3">
    <div>
        <h2 style="font-size:18px;font-weight:700;">Exit Management, Clearance Checklists &amp; 3-Year Retention</h2>
        <div class="th-text-muted">Per the Nigeria Labour Act, terminated employee records are deactivated immediately while retained securely for 3 years post-exit.</div>
    </div>
    <button type="button" class="th-btn th-btn-primary" data-modal-open="modal-start-offboard">
        <i data-lucide="user-minus"></i> Initiate Offboarding
    </button>
</div>

<div class="th-stack">
    @forelse($cases as $case)
        <div class="th-card">
            <div class="th-card-header">
                <div>
                    <div class="th-row" style="gap:8px;">
                        <strong style="font-size:15.5px;">{{ $case->person?->full_name }}</strong>
                        <span class="th-badge th-badge-neutral">{{ $case->company?->short_name }} ({{ $case->employment?->staff_id }})</span>
                        <span class="th-badge th-badge-info">{{ ucfirst(str_replace('_', ' ', $case->exit_type)) }}</span>
                    </div>
                    <div class="th-text-muted th-mt-1">
                        Exit Date: <strong>{{ $case->exit_date->format('d M Y') }}</strong> ·
                        Statutory 3-Year Retention Lock Until: <strong>{{ $case->retention_until->format('d M Y') }}</strong> ·
                        Portal Account: <strong>{{ $case->account_deactivated ? 'Deactivated' : 'Pending Deactivation' }}</strong>
                    </div>
                </div>
                <div class="th-row">
                    <span class="th-badge {{ $case->approval_status === 'approved' ? 'th-badge-success' : 'th-badge-warning' }}">
                        {{ ucfirst(str_replace('_', ' ', $case->approval_status)) }}
                    </span>
                    @if($case->approval_status !== 'approved')
                        <form method="POST" action="{{ route('hr.offboarding.finalize', $case->id) }}">
                            @csrf
                            <button type="submit" class="th-btn th-btn-danger th-btn-sm">Approve Final Clearance &amp; Deactivate</button>
                        </form>
                    @endif
                </div>
            </div>
            <div class="th-card-body">
                <div class="th-grid th-grid-3">
                    <div>
                        <div class="th-label th-mb-2">Handover Tasks</div>
                        @foreach($case->handover_tasks ?? [] as $t)
                            <div style="font-size:12.5px;margin-bottom:4px;">{{ !empty($t['done']) ? '☑' : '☐' }} {{ $t['item'] }}</div>
                        @endforeach
                    </div>
                    <div>
                        <div class="th-label th-mb-2">Document Checklist</div>
                        @foreach($case->document_checklist ?? [] as $t)
                            <div style="font-size:12.5px;margin-bottom:4px;">{{ !empty($t['done']) ? '☑' : '☐' }} {{ $t['item'] }}</div>
                        @endforeach
                    </div>
                    <div>
                        <div class="th-label th-mb-2">Company Property</div>
                        @foreach($case->property_checklist ?? [] as $t)
                            <div style="font-size:12.5px;margin-bottom:4px;">{{ !empty($t['done']) ? '☑' : '☐' }} {{ $t['item'] }}</div>
                        @endforeach
                    </div>
                </div>
                @if($case->notes)
                    <div class="th-text-muted th-mt-2"><strong>Notes:</strong> {{ $case->notes }}</div>
                @endif
            </div>
        </div>
    @empty
        <div class="th-card th-empty">No offboarding cases recorded.</div>
    @endforelse
</div>

<div class="th-modal-backdrop" id="modal-start-offboard">
    <div class="th-modal">
        <div class="th-modal-header"><h3 class="th-card-title">Initiate Employee Offboarding</h3><button type="button" class="th-btn th-btn-ghost th-btn-sm" data-modal-close>&times;</button></div>
        <div class="th-modal-body">
            <form method="POST" action="{{ route('hr.offboarding.store') }}" class="th-stack">
                @csrf
                <div class="th-field">
                    <label class="th-label">Employment Assignment *</label>
                    <select name="employment_id" class="th-select" required>
                        @foreach($activeEmployments as $emp)
                            <option value="{{ $emp->id }}">{{ $emp->person?->full_name }} — {{ $emp->company?->short_name }} ({{ $emp->staff_id }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="th-form-grid">
                    <div class="th-field"><label class="th-label">Exit Date *</label><input type="date" name="exit_date" value="{{ now()->toDateString() }}" class="th-input" required></div>
                    <div class="th-field">
                        <label class="th-label">Exit Type *</label>
                        <select name="exit_type" class="th-select">
                            <option value="resignation">Resignation</option>
                            <option value="termination">Termination</option>
                            <option value="retirement">Retirement</option>
                            <option value="contract_end">End of Contract</option>
                        </select>
                    </div>
                </div>
                <div class="th-field"><label class="th-label">Exit Notes</label><textarea name="notes" class="th-textarea" rows="3"></textarea></div>
                <div class="th-row" style="justify-content:flex-end;"><button type="submit" class="th-btn th-btn-danger">Start Offboarding Case</button></div>
            </form>
        </div>
    </div>
</div>
@endsection
