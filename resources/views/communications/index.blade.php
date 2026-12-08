@extends('layouts.app')

@section('title', 'Messages')
@section('page_title', 'Messages')
@section('breadcrumbs')
    <span>Messages</span>
@endsection

@section('content')
<div class="th-between th-mb-3">
    <div>
        <h2 style="font-size:18px;font-weight:700;">Messaging Centre</h2>
        <div class="th-text-muted">Send WhatsApp or SMS messages to individual staff or company groups, and inspect real delivery statuses.</div>
    </div>
    <div class="th-row">
        <a href="{{ route('celebrations.approvals') }}" class="th-btn th-btn-secondary">
            <i data-lucide="cake"></i> Birthday Approvals
        </a>
        @perm('communications.manage')
            <a href="{{ route('communications.create') }}" class="th-btn th-btn-primary">
                <i data-lucide="send"></i> New Message
            </a>
        @endperm
    </div>
</div>

<!-- Separate Group Broadcasts vs Individual / Test Messages -->
<div class="th-tabs">
    <a href="{{ route('communications.index', ['tab' => 'broadcasts']) }}" class="th-tab {{ $tab === 'broadcasts' ? 'active' : '' }}">
        Group Broadcasts ({{ $messages->total() }})
    </a>
    <a href="{{ route('communications.index', ['tab' => 'direct']) }}" class="th-tab {{ $tab === 'direct' ? 'active' : '' }}">
        Delivery &amp; Test History ({{ $directMessages->total() }})
    </a>
</div>

@if($tab === 'direct')
    <div class="th-card">
        <div class="th-card-header">
            <div>
                <h3 class="th-card-title">WhatsApp &amp; SMS Delivery History (Individual, Test &amp; Broadcast Items)</h3>
                <div class="th-card-subtitle">API acceptance shows as <strong>Submitted</strong>. Final delivery/read/failure updates come directly from Meta &amp; SMS provider webhooks.</div>
            </div>
        </div>
        <div class="th-table-wrap">
            <table class="th-table">
                <thead>
                    <tr>
                        <th>Date (WAT)</th>
                        <th>Recipient</th>
                        <th>Channel</th>
                        <th>Type</th>
                        <th>Message</th>
                        <th>Status</th>
                        <th>Failure Reason / Ref</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($directMessages as $dm)
                        <tr>
                            <td class="tabular" style="white-space:nowrap;">{{ $dm->created_at->format('d M Y, H:i') }}</td>
                            <td>
                                @if($dm->person)
                                    <a href="{{ route('employees.show', $dm->person_id) }}" style="font-weight:600;">{{ $dm->person->full_name }}</a>
                                @else
                                    <strong>{{ $dm->recipient_address }}</strong>
                                @endif
                                <div class="th-text-muted tabular" style="font-size:11.5px;">{{ $dm->recipient_address }}</div>
                            </td>
                            <td><span class="th-badge th-badge-info">{{ strtoupper($dm->channel) }}</span></td>
                            <td>
                                @if($dm->is_test)
                                    <span class="th-badge th-badge-warning">Test</span>
                                @elseif($dm->message_id)
                                    <span class="th-badge th-badge-neutral">Broadcast</span>
                                @else
                                    <span class="th-badge th-badge-neutral">Direct</span>
                                @endif
                            </td>
                            <td style="max-width:260px;">{{ \Illuminate\Support\Str::limit($dm->body, 90) }}</td>
                            <td>
                                @php
                                    $dCls = match($dm->status) {
                                        'delivered', 'read', 'opened' => 'th-badge-success',
                                        'submitted', 'sent', 'ready' => 'th-badge-info',
                                        'failed' => 'th-badge-danger',
                                        default => 'th-badge-warning',
                                    };
                                    $dLabel = match($dm->status) {
                                        'opened' => 'Opened in WhatsApp',
                                        'ready' => 'Ready in WhatsApp',
                                        default => ucfirst($dm->status),
                                    };
                                    $waUrl = $dm->provider_response['direct_url'] ?? ($dm->channel === 'whatsapp' ? app(\App\Services\WhatsAppCloudService::class)->buildDirectLink($dm->recipient_address, $dm->body) : null);
                                @endphp
                                <span class="th-badge {{ $dCls }}">{{ $dLabel }}</span>
                            </td>
                            <td style="font-size:12px;">
                                @if($dm->failure_reason)
                                    <span style="color:#991B1B;">{{ $dm->failure_reason }}</span>
                                @elseif($dm->provider === 'whatsapp_direct_app' && $waUrl)
                                    <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer" class="th-btn th-btn-success th-btn-sm" style="height:26px;font-size:11.5px;padding:0 9px;">
                                        <i data-lucide="message-circle" style="width:12px;height:12px;"></i> Open WhatsApp
                                    </a>
                                @else
                                    <span class="th-text-muted">{{ $dm->provider_message_id ? \Illuminate\Support\Str::limit($dm->provider_message_id, 22) : ($dm->provider ?? '—') }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="th-empty">No WhatsApp or SMS messages sent yet. Open a staff profile to send a test message, or click New Message.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div style="padding:12px 20px;">{{ $directMessages->links() }}</div>
    </div>
@else
    <div class="th-card">
        <div class="th-card-header">
            <h3 class="th-card-title">Group Broadcasts</h3>
            <form method="GET" action="{{ route('communications.index') }}" class="th-row" style="gap:8px;">
                <select name="company_id" class="th-select" style="width:auto;min-height:32px;height:32px;padding:4px 8px;">
                    <option value="">All Companies</option>
                    @foreach($companies as $c)
                        <option value="{{ $c->id }}" {{ (string)request('company_id') === (string)$c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                    @endforeach
                </select>
                <select name="channel" class="th-select" style="width:auto;min-height:32px;height:32px;padding:4px 8px;">
                    <option value="">All Channels</option>
                    <option value="whatsapp" {{ request('channel') === 'whatsapp' ? 'selected' : '' }}>WhatsApp</option>
                    <option value="sms" {{ request('channel') === 'sms' ? 'selected' : '' }}>SMS</option>
                    <option value="email" {{ request('channel') === 'email' ? 'selected' : '' }}>Email</option>
                </select>
                <button type="submit" class="th-btn th-btn-navy th-btn-sm">Filter</button>
            </form>
        </div>
        <div class="th-table-wrap">
            <table class="th-table">
                <thead>
                    <tr>
                        <th>Subject</th>
                        <th>Company</th>
                        <th>Channels</th>
                        <th>Recipients</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($messages as $msg)
                        <tr>
                            <td>
                                <strong>{{ $msg->subject }}</strong>
                                <div class="th-text-muted" style="font-size:11.5px;">{{ ucfirst($msg->audience_type) }}</div>
                            </td>
                            <td>{{ $msg->company?->code ?? 'ALL' }}</td>
                            <td>
                                @foreach($msg->channels ?? [] as $ch)
                                    <span class="th-badge th-badge-info" style="font-size:10.5px;">{{ strtoupper($ch) }}</span>
                                @endforeach
                            </td>
                            <td class="tabular"><strong>{{ $msg->recipients_count ?: $msg->total_recipients }}</strong></td>
                            <td>
                                @php
                                    $mCls = match($msg->status) {
                                        'sent' => 'th-badge-success',
                                        'pending_approval', 'scheduled', 'partially_failed' => 'th-badge-warning',
                                        'rejected', 'failed' => 'th-badge-danger',
                                        default => 'th-badge-neutral',
                                    };
                                @endphp
                                <span class="th-badge {{ $mCls }}">{{ ucfirst(str_replace('_', ' ', $msg->status)) }}</span>
                            </td>
                            <td class="tabular th-text-muted">{{ ($msg->sent_at ?? $msg->scheduled_at ?? $msg->created_at)?->format('d M Y, H:i') }}</td>
                            <td>
                                <div class="th-row" style="gap:6px;">
                                    @if(in_array($msg->status, ['draft', 'pending_approval', 'scheduled']))
                                        @perm('communications.approve')
                                            <form method="POST" action="{{ route('communications.approve', $msg->id) }}" onsubmit="return confirm('Send this broadcast to {{ $msg->total_recipients }} recipient(s)?');">
                                                @csrf
                                                <button type="submit" class="th-btn th-btn-success th-btn-sm">Send Now</button>
                                            </form>
                                        @endperm
                                    @endif
                                    <a href="{{ route('communications.index', ['tab' => 'direct']) }}" class="th-btn th-btn-secondary th-btn-sm">Delivery Log</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="th-empty">No group broadcasts yet. Click <strong>New Message</strong> to send a WhatsApp or SMS broadcast.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div style="padding:12px 20px;">{{ $messages->links() }}</div>
    </div>
@endif
@endsection
