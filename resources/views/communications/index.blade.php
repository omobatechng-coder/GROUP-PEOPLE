@extends('layouts.app')

@section('title', 'Communication Centre')
@section('page_title', 'Internal Communication Centre')
@section('breadcrumbs')
    <span>Communications</span>
@endsection

@section('content')
<div class="th-between th-mb-3">
    <div>
        <h2 style="font-size:18px;font-weight:700;">Announcements &amp; Multi-Channel Broadcasts</h2>
        <div class="th-text-muted">Manage drafts, approval queues, scheduled notices, and WhatsApp/Email broadcasts across participating companies.</div>
    </div>
    <div class="th-row">
        <a href="{{ route('communications.acknowledgements') }}" class="th-btn th-btn-secondary">
            <i data-lucide="clipboard-check"></i> Acknowledgements
        </a>
        @perm('communications.manage')
            <a href="{{ route('communications.create') }}" class="th-btn th-btn-primary">
                <i data-lucide="pen-square"></i> Compose Message
            </a>
        @endperm
    </div>
</div>

<!-- Status Summary -->
<div class="th-grid th-grid-6 th-mb-3">
    <a href="{{ route('communications.index', ['status' => 'draft']) }}" class="th-metric-card">
        <div class="th-metric-label">Drafts</div>
        <div class="th-metric-value">{{ $stats['draft'] }}</div>
    </a>
    <a href="{{ route('communications.index', ['status' => 'pending_approval']) }}" class="th-metric-card">
        <div class="th-metric-label">Awaiting Approval</div>
        <div class="th-metric-value" style="color:#B45309;">{{ $stats['pending_approval'] }}</div>
    </a>
    <a href="{{ route('communications.index', ['status' => 'scheduled']) }}" class="th-metric-card">
        <div class="th-metric-label">Scheduled</div>
        <div class="th-metric-value" style="color:#1E40AF;">{{ $stats['scheduled'] }}</div>
    </a>
    <a href="{{ route('communications.index', ['status' => 'sent']) }}" class="th-metric-card">
        <div class="th-metric-label">Sent</div>
        <div class="th-metric-value" style="color:#065F46;">{{ $stats['sent'] }}</div>
    </a>
    <a href="{{ route('communications.index', ['status' => 'failed']) }}" class="th-metric-card">
        <div class="th-metric-label">Failed</div>
        <div class="th-metric-value" style="color:#991B1B;">{{ $stats['failed'] }}</div>
    </a>
    <a href="{{ route('communications.index', ['status' => 'rejected']) }}" class="th-metric-card">
        <div class="th-metric-label">Rejected</div>
        <div class="th-metric-value">{{ $stats['rejected'] }}</div>
    </a>
</div>

<!-- Filters -->
<div class="th-card th-mb-3">
    <div class="th-card-body">
        <form method="GET" action="{{ route('communications.index') }}" class="th-row" style="gap:12px;">
            <input type="text" name="search" value="{{ request('search') }}" class="th-input" style="max-width:260px;" placeholder="Search subject...">
            <select name="company_id" class="th-select" style="max-width:220px;">
                <option value="">All Companies</option>
                @foreach($companies as $c)
                    <option value="{{ $c->id }}" {{ (string)request('company_id') === (string)$c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                @endforeach
            </select>
            <select name="channel" class="th-select" style="max-width:160px;">
                <option value="">All Channels</option>
                <option value="email" {{ request('channel') === 'email' ? 'selected' : '' }}>Email</option>
                <option value="whatsapp" {{ request('channel') === 'whatsapp' ? 'selected' : '' }}>WhatsApp</option>
            </select>
            <select name="status" class="th-select" style="max-width:180px;">
                <option value="">All Statuses</option>
                @foreach(['draft','pending_approval','scheduled','sent','failed','rejected'] as $st)
                    <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ ucfirst(str_replace('_', ' ', $st)) }}</option>
                @endforeach
            </select>
            <button type="submit" class="th-btn th-btn-navy th-btn-sm">Filter</button>
            <a href="{{ route('communications.index') }}" class="th-btn th-btn-ghost th-btn-sm">Reset</a>
        </form>
    </div>
</div>

<!-- Message Table -->
<div class="th-card">
    <div class="th-table-wrap">
        <table class="th-table">
            <thead>
                <tr>
                    <th>Subject &amp; Audience</th>
                    <th>Company</th>
                    <th>Channels</th>
                    <th>Recipients</th>
                    <th>Status</th>
                    <th>Sender &amp; Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($messages as $msg)
                    <tr>
                        <td>
                            <strong style="color:var(--navy-900);">{{ $msg->subject }}</strong>
                            <div class="th-text-muted" style="font-size:11.5px;">
                                Audience: {{ ucfirst($msg->audience_type) }}
                                @if($msg->require_acknowledgement) · <strong>Acknowledgement Required</strong> @endif
                            </div>
                        </td>
                        <td><span class="th-badge th-badge-neutral">{{ $msg->company?->short_name ?? 'GROUP-WIDE' }}</span></td>
                        <td>
                            @foreach($msg->channels ?? [] as $ch)
                                <span class="th-badge th-badge-info" style="font-size:10.5px;">{{ strtoupper($ch) }}</span>
                            @endforeach
                        </td>
                        <td class="tabular">
                            <strong>{{ $msg->recipients_count ?: $msg->total_recipients }}</strong>
                            @if($msg->require_acknowledgement && $msg->recipients_count > 0)
                                <div class="th-text-muted" style="font-size:11px;">{{ $msg->acknowledged_count }}/{{ $msg->recipients_count }} ack.</div>
                            @endif
                        </td>
                        <td>
                            @php
                                $mCls = match($msg->status) {
                                    'sent' => 'th-badge-success',
                                    'pending_approval', 'scheduled' => 'th-badge-warning',
                                    'rejected', 'failed' => 'th-badge-danger',
                                    default => 'th-badge-neutral',
                                };
                            @endphp
                            <span class="th-badge {{ $mCls }}">{{ ucfirst(str_replace('_', ' ', $msg->status)) }}</span>
                        </td>
                        <td style="font-size:12px;">
                            <div>{{ $msg->sender?->name }}</div>
                            <div class="th-text-muted tabular">{{ ($msg->sent_at ?? $msg->scheduled_at ?? $msg->created_at)?->format('d M Y, H:i') }}</div>
                        </td>
                        <td>
                            <div class="th-row" style="gap:6px;">
                                @if(in_array($msg->status, ['draft', 'pending_approval', 'scheduled']))
                                    @perm('communications.approve')
                                        <form method="POST" action="{{ route('communications.approve', $msg->id) }}">
                                            @csrf
                                            <button type="submit" class="th-btn th-btn-success th-btn-sm">Approve &amp; Send</button>
                                        </form>
                                        <form method="POST" action="{{ route('communications.reject', $msg->id) }}">
                                            @csrf
                                            <button type="submit" class="th-btn th-btn-danger th-btn-sm">Reject</button>
                                        </form>
                                    @endperm
                                @endif
                                @if($msg->require_acknowledgement)
                                    <a href="{{ route('communications.acknowledgements', ['message_id' => $msg->id]) }}" class="th-btn th-btn-secondary th-btn-sm">Track Ack</a>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="th-empty">No messages found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div style="padding:12px 20px;">{{ $messages->links() }}</div>
</div>
@endsection
