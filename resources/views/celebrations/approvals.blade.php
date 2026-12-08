@extends('layouts.app')

@section('title', 'Birthday Approval Queue')
@section('page_title', 'Birthday & Celebration Approval Queue')
@section('breadcrumbs')
    <a href="{{ route('celebrations.index') }}">Celebrations</a> <span>/</span> <span>Approval Queue</span>
@endsection

@section('content')
<div class="th-alert th-alert-info">
    <i data-lucide="shield-alert" style="width:18px;height:18px;flex-shrink:0;"></i>
    <div><strong>Mandatory Governance Rule:</strong> TEAMHUB strictly prevents sending any birthday or celebration greeting via WhatsApp or Email until it has been explicitly reviewed and approved by authorised management.</div>
</div>

<div class="th-between th-mb-3">
    <div class="th-row">
        <a href="{{ route('celebrations.approvals') }}" class="th-btn {{ !request('status') ? 'th-btn-navy' : 'th-btn-secondary' }} th-btn-sm">All</a>
        <a href="{{ route('celebrations.approvals', ['status' => 'pending_approval']) }}" class="th-btn {{ request('status') === 'pending_approval' ? 'th-btn-navy' : 'th-btn-secondary' }} th-btn-sm">Awaiting Approval</a>
        <a href="{{ route('celebrations.approvals', ['status' => 'approved']) }}" class="th-btn {{ request('status') === 'approved' ? 'th-btn-navy' : 'th-btn-secondary' }} th-btn-sm">Approved</a>
        <a href="{{ route('celebrations.approvals', ['status' => 'rejected']) }}" class="th-btn {{ request('status') === 'rejected' ? 'th-btn-navy' : 'th-btn-secondary' }} th-btn-sm">Rejected</a>
    </div>
    <a href="{{ route('celebrations.card-studio') }}" class="th-btn th-btn-secondary th-btn-sm">
        <i data-lucide="palette"></i> Open Greeting Card Studio
    </a>
</div>

<div class="th-stack">
    @forelse($celebrations as $cel)
        <div class="th-card">
            <div class="th-card-header" style="border-left:4px solid {{ $cel->company?->primary_color ?? '#1E4E8C' }};">
                <div class="th-row" style="gap:14px;">
                    @if($cel->person?->photoUrl())
                        <img src="{{ $cel->person->photoUrl() }}" alt="{{ $cel->person->full_name }}" class="th-avatar th-avatar-lg">
                    @else
                        <div class="th-avatar th-avatar-lg">{{ $cel->person?->initials }}</div>
                    @endif
                    <div>
                        <div class="th-row" style="gap:8px;">
                            <strong style="font-size:15.5px;">{{ $cel->person?->full_name }}</strong>
                            <span class="th-badge th-badge-neutral">{{ ucfirst(str_replace('_', ' ', $cel->type)) }}</span>
                            <span class="th-badge {{ $cel->approval_status === 'approved' ? 'th-badge-success' : ($cel->approval_status === 'rejected' ? 'th-badge-danger' : 'th-badge-warning') }}">
                                {{ ucfirst(str_replace('_', ' ', $cel->approval_status)) }}
                            </span>
                        </div>
                        <div class="th-text-muted" style="margin-top:3px;">
                            {{ $cel->company?->name }} · {{ $cel->person?->primaryEmployment?->department?->name ?? 'General' }} · Date: <strong>{{ $cel->celebration_date->format('d M Y') }}</strong>
                        </div>
                    </div>
                </div>
                <div class="th-row">
                    <img src="{{ $cel->company?->logoUrl() }}" alt="{{ $cel->company?->short_name }}" style="width:36px;height:36px;border-radius:6px;">
                </div>
            </div>

            <div class="th-card-body">
                <div class="th-grid th-grid-sidebar">
                    <!-- Editable Message Form -->
                    <form method="POST" action="{{ route('celebrations.update', $cel->id) }}" class="th-stack" style="gap:10px;">
                        @csrf @method('PUT')
                        <div class="th-form-grid">
                            <div class="th-field">
                                <label class="th-label">Greeting Headline</label>
                                <input type="text" name="title" value="{{ $cel->title }}" class="th-input">
                            </div>
                            <div class="th-field">
                                <label class="th-label">Scheduled Dispatch (WAT)</label>
                                <input type="datetime-local" name="scheduled_for" value="{{ $cel->scheduled_for?->format('Y-m-d\TH:i') }}" class="th-input">
                            </div>
                        </div>
                        <div class="th-field">
                            <label class="th-label">Personalised Message Preview</label>
                            <textarea name="message_body" class="th-textarea" rows="3">{{ $cel->message_body }}</textarea>
                        </div>
                        <div class="th-row">
                            @perm('celebrations.manage')
                                <button type="submit" class="th-btn th-btn-secondary th-btn-sm">Save Edits / Reschedule</button>
                            @endperm
                            <a href="{{ route('celebrations.card-studio', ['celebration_id' => $cel->id]) }}" class="th-btn th-btn-secondary th-btn-sm">
                                <i data-lucide="image"></i> Preview Greeting Card
                            </a>
                        </div>
                    </form>

                    <!-- Delivery Status & Approval Actions -->
                    <div style="background:var(--bg-subtle);padding:14px;border-radius:8px;border:1px solid var(--border-subtle);" class="th-stack">
                        <div style="font-size:12px;font-weight:700;text-transform:uppercase;color:var(--text-muted);">Channel Delivery Status</div>
                        <div class="th-between" style="font-size:13px;">
                            <span>WhatsApp</span>
                            <span class="th-badge th-badge-neutral">{{ ucfirst(str_replace('_', ' ', $cel->whatsapp_status)) }}</span>
                        </div>
                        <div class="th-between" style="font-size:13px;">
                            <span>Email</span>
                            <span class="th-badge th-badge-neutral">{{ ucfirst(str_replace('_', ' ', $cel->email_status)) }}</span>
                        </div>
                        @if($cel->approver)
                            <div class="th-text-muted" style="font-size:11.5px;">
                                Reviewed by {{ $cel->approver->name }} on {{ $cel->approved_at?->format('d M Y, H:i') }}
                            </div>
                        @endif

                        @perm('celebrations.approve')
                        <div class="th-stack" style="gap:8px;margin-top:8px;padding-top:10px;border-top:1px solid var(--border-subtle);">
                            @if($cel->approval_status !== 'approved')
                                <form method="POST" action="{{ route('celebrations.approve', $cel->id) }}">
                                    @csrf
                                    <button type="submit" class="th-btn th-btn-success" style="width:100%;">
                                        <i data-lucide="check"></i> Approve Greeting
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('celebrations.reject', $cel->id) }}">
                                    @csrf
                                    <button type="submit" class="th-btn th-btn-danger th-btn-sm" style="width:100%;">
                                        Reject / Return
                                    </button>
                                </form>
                            @else
                                @php
                                    $celWaPhone = $cel->person?->whatsapp_number ?: $cel->person?->phone_primary;
                                    $celWaUrl = $celWaPhone ? app(\App\Services\WhatsAppCloudService::class)->buildDirectLink($celWaPhone, $cel->message_body) : null;
                                @endphp
                                @if($celWaUrl && $cel->person?->whatsapp_opt_in)
                                    <a href="{{ $celWaUrl }}" target="_blank" rel="noopener noreferrer" class="th-btn th-btn-success" style="width:100%;">
                                        <i data-lucide="message-circle"></i> Open &amp; Send in WhatsApp
                                    </a>
                                @endif
                                <form method="POST" action="{{ route('celebrations.dispatch', $cel->id) }}">
                                    @csrf
                                    <button type="submit" class="th-btn th-btn-primary th-btn-sm" style="width:100%;">
                                        <i data-lucide="send"></i> Log / Dispatch Approved Greeting
                                    </button>
                                </form>
                            @endif
                        </div>
                        @endperm
                    </div>
                </div>
            </div>
        </div>
    @empty
        <div class="th-card th-empty">No celebrations match this filter.</div>
    @endforelse
</div>

<div class="th-mt-3">{{ $celebrations->links() }}</div>
@endsection
