@extends('layouts.app')

@section('title', $person->full_name)
@section('page_title', $person->full_name)
@section('breadcrumbs')
    <a href="{{ route('employees.index') }}">Staff</a> <span>/</span> <span>{{ $person->full_name }}</span>
@endsection

@section('content')
@php
    $primary = $person->employments->sortByDesc('is_primary')->first();
    $waTestDefault = "Hello {$person->full_name}, this is a test message from TEAMHUB. Your staff profile has been added successfully.";
    $smsTestDefault = "Hello {$person->full_name}, this is a test SMS from TEAMHUB. Your staff profile has been added successfully.";
@endphp

<!-- Staff Profile Header + Direct WhatsApp / SMS Test & Send Actions -->
<div class="th-card th-mb-3">
    <div class="th-card-body">
        <div class="th-between" style="align-items:flex-start;">
            <div class="th-row" style="gap:16px;">
                @if($person->photoUrl())
                    <img src="{{ $person->photoUrl() }}" alt="{{ $person->full_name }}" class="th-avatar th-avatar-lg">
                @else
                    <div class="th-avatar th-avatar-lg">{{ $person->initials }}</div>
                @endif
                <div>
                    <div class="th-row" style="gap:8px;">
                        <h2 style="font-size:20px;font-weight:700;color:var(--navy-900);">{{ $person->full_name }}</h2>
                        <span class="th-badge {{ ($primary?->employment_status === 'active') ? 'th-badge-success' : ($primary?->employment_status === 'exited' ? 'th-badge-danger' : 'th-badge-warning') }}">
                            {{ ucfirst(str_replace('_', ' ', $primary?->employment_status ?? 'active')) }}
                        </span>
                    </div>
                    <div style="font-size:13.5px;color:var(--text-secondary);margin-top:2px;">
                        <strong>{{ $primary?->job_title ?? 'Staff Member' }}</strong>
                        @if($primary?->department) · {{ $primary->department->name }} @endif
                    </div>
                    <div class="th-row th-mt-2" style="gap:8px;">
                        @foreach($person->employments as $emp)
                            <span class="th-badge th-badge-info" style="border-left:3px solid {{ $emp->company?->primary_color ?? '#1E4E8C' }};">
                                {{ $emp->company?->name }} ({{ $emp->staff_id }})
                            </span>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="th-row" style="gap:8px;">
                @perm('employees.manage')
                    <a href="{{ route('employees.edit', $person->id) }}" class="th-btn th-btn-secondary th-btn-sm">
                        <i data-lucide="pencil"></i> Edit Details
                    </a>
                    <button type="button" class="th-btn th-btn-secondary th-btn-sm" data-modal-open="modal-assign-company">
                        <i data-lucide="building-2"></i> Assign Company
                    </button>
                    @if($primary?->employment_status !== 'exited')
                        <form method="POST" action="{{ route('employees.deactivate', $person->id) }}" onsubmit="return confirm('Deactivate {{ addslashes($person->full_name) }}?');">
                            @csrf
                            <button type="submit" class="th-btn th-btn-danger th-btn-sm">Deactivate</button>
                        </form>
                    @endif
                @endperm
            </div>
        </div>

        <!-- Direct Messaging Action Bar (WhatsApp & SMS Independent Controls) -->
        @perm('communications.manage')
            <div style="margin-top:18px;padding-top:16px;border-top:1px solid var(--border-subtle);" class="th-between">
                <div class="th-row" style="gap:8px;">
                    <button type="button" class="th-btn th-btn-success th-btn-sm" data-modal-open="modal-wa-test">
                        <i data-lucide="message-circle"></i> Send WhatsApp Test
                    </button>
                    <button type="button" class="th-btn th-btn-secondary th-btn-sm" data-modal-open="modal-wa-message">
                        Send WhatsApp Message
                    </button>
                    <button type="button" class="th-btn th-btn-primary th-btn-sm" data-modal-open="modal-sms-test">
                        <i data-lucide="smartphone"></i> Send SMS Test
                    </button>
                    <button type="button" class="th-btn th-btn-secondary th-btn-sm" data-modal-open="modal-sms-message">
                        Send SMS
                    </button>
                </div>
                <div class="th-row" style="gap:8px;font-size:11.5px;">
                    <span class="th-badge {{ $waConfig['configured'] ? 'th-badge-success' : 'th-badge-neutral' }}">
                        WhatsApp: {{ $waConfig['is_direct_app'] ? 'Direct App (Phone / Laptop)' : ($waConfig['cloud_configured'] ? 'Meta Cloud API' : 'Not configured') }}
                    </span>
                    <span class="th-badge {{ $smsConfig['configured'] ? 'th-badge-info' : 'th-badge-neutral' }}">
                        SMS: {{ $smsConfig['configured'] ? strtoupper($smsConfig['provider']) : 'Not configured' }}
                    </span>
                </div>
            </div>
        @endperm
    </div>
</div>

<!-- Clean Profile Tabs -->
@php
    $tabs = [
        'overview' => 'Overview & Contact',
        'communications' => 'Communication History (' . ($person->directMessages->count() + $person->messageRecipients->count()) . ')',
        'employment' => 'Company Assignments (' . $person->employments->count() . ')',
        'documents' => 'Documents (' . $person->documents->count() . ')',
        'leave' => 'Leave',
        'training' => 'Training',
        'activity' => 'Activity',
    ];
@endphp
<div class="th-tabs">
    @foreach($tabs as $key => $label)
        <a href="{{ route('employees.show', ['person' => $person->id, 'tab' => $key]) }}" class="th-tab {{ $activeTab === $key ? 'active' : '' }}">
            {{ $label }}
        </a>
    @endforeach
</div>

@if($activeTab === 'overview')
    <div class="th-grid th-grid-2">
        <div class="th-card">
            <div class="th-card-header"><h3 class="th-card-title">Contact &amp; Messaging Preferences</h3></div>
            <div class="th-card-body th-stack" style="gap:10px;font-size:13.5px;">
                <div class="th-between"><span class="th-text-muted">Phone Number</span><strong class="tabular">{{ $person->phone_primary ?? '—' }}</strong></div>
                <div class="th-between">
                    <span class="th-text-muted">WhatsApp Number</span>
                    <span class="th-row" style="gap:6px;">
                        <strong class="tabular">{{ $person->whatsapp_number ?? '—' }}</strong>
                        <span class="th-badge {{ $person->whatsapp_opt_in ? 'th-badge-success' : 'th-badge-neutral' }}">{{ $person->whatsapp_opt_in ? 'Opted In' : 'Opted Out' }}</span>
                    </span>
                </div>
                <div class="th-between">
                    <span class="th-text-muted">SMS Number</span>
                    <span class="th-row" style="gap:6px;">
                        <strong class="tabular">{{ $person->sms_number ?? $person->phone_primary ?? '—' }}</strong>
                        <span class="th-badge {{ $person->sms_opt_in ? 'th-badge-success' : 'th-badge-neutral' }}">{{ $person->sms_opt_in ? 'Permitted' : 'Opted Out' }}</span>
                    </span>
                </div>
                <div class="th-between"><span class="th-text-muted">Email Address</span><strong>{{ $person->work_email ?? '—' }}</strong></div>
                <div class="th-between">
                    <span class="th-text-muted">Date of Birth</span>
                    <strong>{{ $canViewSensitive ? ($person->date_of_birth?->format('d M Y') ?? '—') : ($person->birthday_month_day ?? '—') }}</strong>
                </div>
                <div class="th-between">
                    <span class="th-text-muted">Portal Login</span>
                    <strong>{{ $person->user ? ucfirst($person->user->status) . ' (' . $person->user->primaryRoleName() . ')' : 'None (No Login Account)' }}</strong>
                </div>
            </div>
        </div>

        <div class="th-card">
            <div class="th-card-header"><h3 class="th-card-title">Company Assignments ({{ $person->employments->count() }})</h3></div>
            <div class="th-card-body th-stack">
                @foreach($person->employments as $emp)
                    <div style="padding:12px;border:1px solid var(--border-subtle);border-left:4px solid {{ $emp->company?->primary_color }};border-radius:6px;">
                        <div class="th-between">
                            <strong>{{ $emp->company?->name }}</strong>
                            <span class="th-badge th-badge-neutral">{{ $emp->staff_id }}</span>
                        </div>
                        <div class="th-text-muted th-mt-1">
                            {{ $emp->job_title }} @if($emp->department) · {{ $emp->department->name }} @endif
                        </div>
                        <div class="th-text-muted" style="font-size:11.5px;margin-top:4px;">
                            Started: {{ $emp->start_date?->format('d M Y') }} · Status: {{ ucfirst(str_replace('_', ' ', $emp->employment_status)) }}
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

@elseif($activeTab === 'communications')
    <div class="th-card">
        <div class="th-card-header">
            <div>
                <h3 class="th-card-title">WhatsApp &amp; SMS Delivery History</h3>
                <div class="th-card-subtitle">Honest delivery tracking: API acceptance shows as <strong>Submitted</strong> until provider webhook confirms <strong>Sent</strong>, <strong>Delivered</strong>, <strong>Read</strong>, or <strong>Failed</strong>.</div>
            </div>
        </div>
        <div class="th-table-wrap">
            <table class="th-table">
                <thead>
                    <tr>
                        <th>Date (WAT)</th>
                        <th>Channel</th>
                        <th>Recipient</th>
                        <th>Message</th>
                        <th>Status</th>
                        <th>Provider / Failure Reason</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($person->directMessages as $dm)
                        <tr>
                            <td class="tabular" style="white-space:nowrap;">{{ $dm->created_at->format('d M Y, H:i') }}</td>
                            <td>
                                <span class="th-badge th-badge-info">{{ strtoupper($dm->channel) }}</span>
                                @if($dm->is_test)<span class="th-badge th-badge-neutral" style="font-size:10px;">Test</span>@endif
                            </td>
                            <td class="tabular">{{ $dm->recipient_address }}</td>
                            <td style="max-width:300px;">{{ \Illuminate\Support\Str::limit($dm->body, 110) }}</td>
                            <td>
                                @php
                                    $cls = match($dm->status) {
                                        'delivered', 'read', 'opened' => 'th-badge-success',
                                        'submitted', 'sent', 'ready' => 'th-badge-info',
                                        'failed' => 'th-badge-danger',
                                        default => 'th-badge-warning',
                                    };
                                    $statusLabel = match($dm->status) {
                                        'opened' => 'Opened in WhatsApp',
                                        'ready' => 'Ready in WhatsApp',
                                        default => ucfirst($dm->status),
                                    };
                                    $directUrl = $dm->provider_response['direct_url'] ?? ($dm->channel === 'whatsapp' ? app(\App\Services\WhatsAppCloudService::class)->buildDirectLink($dm->recipient_address, $dm->body) : null);
                                @endphp
                                <span class="th-badge {{ $cls }}">{{ $statusLabel }}</span>
                            </td>
                            <td style="font-size:12px;">
                                @if($dm->failure_reason)
                                    <span style="color:#991B1B;">{{ $dm->failure_reason }}</span>
                                @elseif($dm->provider === 'whatsapp_direct_app' && $directUrl)
                                    <a href="{{ $directUrl }}" target="_blank" rel="noopener noreferrer" class="th-btn th-btn-success th-btn-sm" style="height:26px;font-size:11.5px;padding:0 9px;">
                                        <i data-lucide="external-link" style="width:12px;height:12px;"></i> Open WhatsApp
                                    </a>
                                @else
                                    <span class="th-text-muted">{{ $dm->provider }} @if($dm->provider_message_id) · <code>{{ \Illuminate\Support\Str::limit($dm->provider_message_id, 18) }}</code> @endif</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="th-empty">No WhatsApp or SMS messages sent to {{ $person->full_name }} yet. Use the test or message buttons above to send one.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

@elseif($activeTab === 'employment')
    <div class="th-card">
        <div class="th-card-header">
            <h3 class="th-card-title">Employment Assignments</h3>
            @perm('employees.manage')
                <div class="th-row">
                    <button type="button" class="th-btn th-btn-secondary th-btn-sm" data-modal-open="modal-transfer">Transfer / Change Role</button>
                    <button type="button" class="th-btn th-btn-primary th-btn-sm" data-modal-open="modal-assign-company">Add Company Assignment</button>
                </div>
            @endperm
        </div>
        <div class="th-table-wrap">
            <table class="th-table">
                <thead><tr><th>Company</th><th>Staff ID</th><th>Department</th><th>Job Title</th><th>Start Date</th><th>Status</th></tr></thead>
                <tbody>
                    @foreach($person->employments as $emp)
                        <tr>
                            <td><strong>{{ $emp->company?->name }}</strong></td>
                            <td><code>{{ $emp->staff_id }}</code></td>
                            <td>{{ $emp->department?->name ?? '—' }}</td>
                            <td>{{ $emp->job_title }}</td>
                            <td class="tabular">{{ $emp->start_date?->format('d M Y') }}</td>
                            <td><span class="th-badge {{ $emp->employment_status === 'active' ? 'th-badge-success' : 'th-badge-warning' }}">{{ ucfirst(str_replace('_', ' ', $emp->employment_status)) }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

@elseif($activeTab === 'documents')
    <div class="th-card">
        <div class="th-card-header"><h3 class="th-card-title">Private Staff Documents</h3></div>
        <div class="th-table-wrap">
            <table class="th-table">
                <thead><tr><th>Title</th><th>Category</th><th>Expiry</th><th>Download</th></tr></thead>
                <tbody>
                    @forelse($person->documents as $doc)
                        <tr>
                            <td><strong>{{ $doc->title }}</strong></td>
                            <td>{{ ucfirst($doc->category) }}</td>
                            <td class="tabular">{{ $doc->expiry_date?->format('d M Y') ?? 'No Expiry' }}</td>
                            <td><a href="{{ route('hr.documents.download', $doc->id) }}" class="th-btn th-btn-secondary th-btn-sm">Download</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="th-empty">No documents uploaded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

@elseif($activeTab === 'leave')
    <div class="th-card">
        <div class="th-card-header"><h3 class="th-card-title">Leave Requests</h3></div>
        <div class="th-table-wrap">
            <table class="th-table">
                <thead><tr><th>Type</th><th>Dates</th><th>Days</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse($person->leaveRequests as $lr)
                        <tr>
                            <td>{{ ucfirst($lr->leave_type) }}</td>
                            <td class="tabular">{{ $lr->start_date->format('d M Y') }} – {{ $lr->end_date->format('d M Y') }}</td>
                            <td class="tabular">{{ $lr->days_count }}</td>
                            <td><span class="th-badge th-badge-info">{{ ucfirst($lr->status) }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="th-empty">No leave requests recorded.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

@elseif($activeTab === 'training')
    <div class="th-card">
        <div class="th-card-header"><h3 class="th-card-title">Training Records</h3></div>
        <div class="th-table-wrap">
            <table class="th-table">
                <thead><tr><th>Programme</th><th>Due Date</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse($person->trainingRecords as $tr)
                        <tr>
                            <td><strong>{{ $tr->title }}</strong></td>
                            <td class="tabular">{{ $tr->due_date?->format('d M Y') ?? '—' }}</td>
                            <td><span class="th-badge th-badge-neutral">{{ ucfirst(str_replace('_', ' ', $tr->status)) }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="th-empty">No training records assigned.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

@elseif($activeTab === 'activity')
    <div class="th-card">
        <div class="th-card-header"><h3 class="th-card-title">Audit History</h3></div>
        <div class="th-table-wrap">
            <table class="th-table">
                <thead><tr><th>Timestamp</th><th>Action</th><th>By</th><th>Description</th></tr></thead>
                <tbody>
                    @forelse($activityLogs as $log)
                        <tr>
                            <td class="tabular">{{ $log->created_at?->format('d M Y, H:i') }}</td>
                            <td><code>{{ $log->action }}</code></td>
                            <td>{{ $log->user?->name ?? 'System' }}</td>
                            <td>{{ $log->description }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="th-empty">No audit activity yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endif

@php
    $waCleanDigits = app(\App\Services\WhatsAppCloudService::class)->normalizePhone($person->whatsapp_number ?: $person->phone_primary ?: '');
@endphp

<!-- MODAL: Send WhatsApp Test -->
@perm('communications.manage')
<div class="th-modal-backdrop" id="modal-wa-test">
    <div class="th-modal">
        <div class="th-modal-header"><h3 class="th-card-title">Send WhatsApp Test Message</h3><button type="button" class="th-btn th-btn-ghost th-btn-sm" data-modal-close>&times;</button></div>
        <div class="th-modal-body">
            @if($waConfig['is_direct_app'])
                <div class="th-alert th-alert-success"><div><strong>Direct WhatsApp Mode:</strong> Opens WhatsApp directly on your phone or laptop with this message pre-filled, and logs it in TEAMHUB.</div></div>
            @elseif(!$waConfig['cloud_configured'])
                <div class="th-alert th-alert-warning"><div>Meta WhatsApp Cloud API is currently <strong>Not Configured</strong>. Switch to Direct WhatsApp App or enter credentials under <a href="{{ route('settings.index', ['tab' => 'whatsapp']) }}">Settings → WhatsApp</a>.</div></div>
            @endif
            <form method="POST" action="{{ route('employees.send-whatsapp', $person->id) }}" class="th-stack"
                @if($waConfig['is_direct_app'] && strlen($waCleanDigits) >= 10)
                    onsubmit="var txt=this.querySelector('textarea[name=body]').value; window.open('https://wa.me/{{ $waCleanDigits }}?text=' + encodeURIComponent(txt), '_blank', 'noopener');"
                @endif>
                @csrf
                <input type="hidden" name="is_test" value="1">
                <input type="hidden" name="idempotency_key" value="{{ \Illuminate\Support\Str::uuid() }}">
                <div class="th-field">
                    <label class="th-label">Recipient WhatsApp Number</label>
                    <input type="text" class="th-input" value="{{ $person->whatsapp_number ?: $person->phone_primary }}" disabled>
                </div>
                <div class="th-field">
                    <label class="th-label">Test Message (Editable) *</label>
                    <textarea name="body" class="th-textarea" rows="3" required>{{ $waTestDefault }}</textarea>
                </div>
                @if(!$waConfig['is_direct_app'])
                    <div class="th-field">
                        <label class="th-label">Approved Meta Template Name (Optional — for business-initiated messages)</label>
                        <input type="text" name="template_name" class="th-input" placeholder="Leave blank for plain text or enter e.g. hello_world">
                    </div>
                @endif
                <div class="th-row" style="justify-content:flex-end;">
                    <button type="button" class="th-btn th-btn-secondary" data-modal-close>Cancel</button>
                    <button type="submit" class="th-btn th-btn-success">
                        <i data-lucide="message-circle"></i>
                        {{ $waConfig['is_direct_app'] ? 'Open & Send in WhatsApp' : 'Send WhatsApp Test' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL: Send WhatsApp Message -->
<div class="th-modal-backdrop" id="modal-wa-message">
    <div class="th-modal">
        <div class="th-modal-header"><h3 class="th-card-title">Send WhatsApp Message to {{ $person->full_name }}</h3><button type="button" class="th-btn th-btn-ghost th-btn-sm" data-modal-close>&times;</button></div>
        <div class="th-modal-body">
            @if($waConfig['is_direct_app'])
                <div class="th-alert th-alert-success"><div><strong>Direct WhatsApp Mode:</strong> Opens WhatsApp directly on your phone or laptop with your message pre-filled for {{ $person->full_name }}.</div></div>
            @endif
            <form method="POST" action="{{ route('employees.send-whatsapp', $person->id) }}" class="th-stack"
                @if($waConfig['is_direct_app'] && strlen($waCleanDigits) >= 10)
                    onsubmit="var txt=this.querySelector('textarea[name=body]').value; if(txt.trim()){ window.open('https://wa.me/{{ $waCleanDigits }}?text=' + encodeURIComponent(txt), '_blank', 'noopener'); }"
                @endif>
                @csrf
                <input type="hidden" name="is_test" value="0">
                <input type="hidden" name="idempotency_key" value="{{ \Illuminate\Support\Str::uuid() }}">
                <div class="th-field"><label class="th-label">WhatsApp Number</label><input type="text" class="th-input" value="{{ $person->whatsapp_number ?: $person->phone_primary }}" disabled></div>
                <div class="th-field"><label class="th-label">Message *</label><textarea name="body" class="th-textarea" rows="4" required placeholder="Type your WhatsApp message..."></textarea></div>
                @if(!$waConfig['is_direct_app'])
                    <div class="th-field"><label class="th-label">Approved Meta Template Name (Optional)</label><input type="text" name="template_name" class="th-input" placeholder="Optional template name"></div>
                @endif
                <div class="th-row" style="justify-content:flex-end;">
                    <button type="button" class="th-btn th-btn-secondary" data-modal-close>Cancel</button>
                    <button type="submit" class="th-btn th-btn-success">
                        <i data-lucide="message-circle"></i>
                        {{ $waConfig['is_direct_app'] ? 'Open & Send in WhatsApp' : 'Send WhatsApp' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL: Send SMS Test -->
<div class="th-modal-backdrop" id="modal-sms-test">
    <div class="th-modal">
        <div class="th-modal-header"><h3 class="th-card-title">Send SMS Test Message</h3><button type="button" class="th-btn th-btn-ghost th-btn-sm" data-modal-close>&times;</button></div>
        <div class="th-modal-body">
            @if(!$smsConfig['configured'])
                <div class="th-alert th-alert-warning"><div>SMS Gateway is currently <strong>Not Configured</strong>. Configure your provider (e.g. Termii) under <a href="{{ route('settings.index', ['tab' => 'sms']) }}">Settings → SMS Gateway</a>.</div></div>
            @endif
            <form method="POST" action="{{ route('employees.send-sms', $person->id) }}" class="th-stack">
                @csrf
                <input type="hidden" name="is_test" value="1">
                <input type="hidden" name="idempotency_key" value="{{ \Illuminate\Support\Str::uuid() }}">
                <div class="th-field"><label class="th-label">Recipient SMS Number</label><input type="text" class="th-input" value="{{ $person->sms_number ?: $person->phone_primary }}" disabled></div>
                <div class="th-field"><label class="th-label">Test SMS (Editable) *</label><textarea name="body" class="th-textarea" rows="3" required maxlength="918">{{ $smsTestDefault }}</textarea></div>
                <div class="th-row" style="justify-content:flex-end;"><button type="button" class="th-btn th-btn-secondary" data-modal-close>Cancel</button><button type="submit" class="th-btn th-btn-primary">Send SMS Test</button></div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL: Send SMS -->
<div class="th-modal-backdrop" id="modal-sms-message">
    <div class="th-modal">
        <div class="th-modal-header"><h3 class="th-card-title">Send SMS to {{ $person->full_name }}</h3><button type="button" class="th-btn th-btn-ghost th-btn-sm" data-modal-close>&times;</button></div>
        <div class="th-modal-body">
            <form method="POST" action="{{ route('employees.send-sms', $person->id) }}" class="th-stack">
                @csrf
                <input type="hidden" name="is_test" value="0">
                <input type="hidden" name="idempotency_key" value="{{ \Illuminate\Support\Str::uuid() }}">
                <div class="th-field"><label class="th-label">SMS Number</label><input type="text" class="th-input" value="{{ $person->sms_number ?: $person->phone_primary }}" disabled></div>
                <div class="th-field"><label class="th-label">SMS Text *</label><textarea name="body" class="th-textarea" rows="4" required maxlength="918" placeholder="Type your SMS message..."></textarea></div>
                <div class="th-row" style="justify-content:flex-end;"><button type="button" class="th-btn th-btn-secondary" data-modal-close>Cancel</button><button type="submit" class="th-btn th-btn-primary">Send SMS</button></div>
            </form>
        </div>
    </div>
</div>
@endperm

<!-- MODAL: Assign Company -->
@perm('employees.manage')
<div class="th-modal-backdrop" id="modal-assign-company">
    <div class="th-modal">
        <div class="th-modal-header"><h3 class="th-card-title">Assign Additional Company</h3><button type="button" class="th-btn th-btn-ghost th-btn-sm" data-modal-close>&times;</button></div>
        <div class="th-modal-body">
            <form method="POST" action="{{ route('employees.assignments.store', $person->id) }}" class="th-stack">
                @csrf
                <div class="th-form-grid">
                    <div class="th-field"><label class="th-label">Company *</label><select name="company_id" class="th-select" required>@foreach($companies as $co)<option value="{{ $co->id }}">{{ $co->name }}</option>@endforeach</select></div>
                    <div class="th-field"><label class="th-label">Department (Optional)</label><select name="department_id" class="th-select"><option value="">None</option>@foreach($departments as $d)<option value="{{ $d->id }}">{{ $d->company?->code }} — {{ $d->name }}</option>@endforeach</select></div>
                    <div class="th-field"><label class="th-label">Job Title *</label><input type="text" name="job_title" class="th-input" required></div>
                    <div class="th-field"><label class="th-label">Start Date *</label><input type="date" name="start_date" value="{{ now()->toDateString() }}" class="th-input" required></div>
                    <input type="hidden" name="employment_type" value="full_time">
                    <input type="hidden" name="employment_status" value="active">
                </div>
                <div class="th-row" style="justify-content:flex-end;"><button type="button" class="th-btn th-btn-secondary" data-modal-close>Cancel</button><button type="submit" class="th-btn th-btn-primary">Save Assignment</button></div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL: Transfer -->
<div class="th-modal-backdrop" id="modal-transfer">
    <div class="th-modal">
        <div class="th-modal-header"><h3 class="th-card-title">Transfer / Update Role</h3><button type="button" class="th-btn th-btn-ghost th-btn-sm" data-modal-close>&times;</button></div>
        <div class="th-modal-body">
            <form method="POST" action="{{ route('employees.transfer', $person->id) }}" class="th-stack">
                @csrf
                <div class="th-field"><label class="th-label">Assignment *</label><select name="employment_id" class="th-select" required>@foreach($person->employments as $emp)<option value="{{ $emp->id }}">{{ $emp->company?->name }} ({{ $emp->staff_id }}) — {{ $emp->job_title }}</option>@endforeach</select></div>
                <div class="th-form-grid">
                    <div class="th-field"><label class="th-label">Company *</label><select name="to_company_id" class="th-select" required>@foreach($companies as $co)<option value="{{ $co->id }}">{{ $co->name }}</option>@endforeach</select></div>
                    <div class="th-field"><label class="th-label">Department</label><select name="to_department_id" class="th-select"><option value="">None</option>@foreach($departments as $d)<option value="{{ $d->id }}">{{ $d->company?->code }} — {{ $d->name }}</option>@endforeach</select></div>
                    <div class="th-field"><label class="th-label">New Job Title *</label><input type="text" name="new_job_title" class="th-input" required></div>
                    <div class="th-field"><label class="th-label">Effective Date *</label><input type="date" name="effective_date" value="{{ now()->toDateString() }}" class="th-input" required></div>
                </div>
                <div class="th-row" style="justify-content:flex-end;"><button type="button" class="th-btn th-btn-secondary" data-modal-close>Cancel</button><button type="submit" class="th-btn th-btn-primary">Update Role</button></div>
            </form>
        </div>
    </div>
</div>
@endperm
@endsection
