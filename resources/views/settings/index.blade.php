@extends('layouts.app')

@section('title', 'Settings, Integrations & NDPA Compliance')
@section('page_title', 'System Settings, Integrations & Compliance')
@section('breadcrumbs')
    <span>Settings</span> <span>/</span> <span>{{ ucfirst($tab) }}</span>
@endsection

@section('content')
@php
    $settingTabs = [
        'general' => 'Branding & Automation',
        'whatsapp' => 'Meta WhatsApp API',
        'email' => 'Transactional Email',
        'compliance' => 'NDPA Privacy & Breaches',
        'audit' => 'Audit Logs',
        'backups' => 'Database Backups',
    ];
@endphp

<div class="th-tabs">
    @foreach($settingTabs as $key => $label)
        <a href="{{ route('settings.index', ['tab' => $key]) }}" class="th-tab {{ $tab === $key ? 'active' : '' }}">{{ $label }}</a>
    @endforeach
</div>

<!-- TAB 1: GENERAL BRANDING & AUTOMATION -->
@if($tab === 'general')
    <div class="th-grid th-grid-sidebar" style="align-items:start;">
        <form method="POST" action="{{ route('settings.general') }}" class="th-card">
            @csrf
            <div class="th-card-header"><h2 class="th-card-title">Group Identity, Birthday Rules &amp; Retention Policy</h2></div>
            <div class="th-card-body th-stack">
                <div class="th-form-grid">
                    <div class="th-field">
                        <label class="th-label">Portal Name</label>
                        <input type="text" name="portal_name" value="{{ $settings['portal_name'] }}" class="th-input" required>
                    </div>
                    <div class="th-field">
                        <label class="th-label">Official Tagline</label>
                        <input type="text" name="portal_tagline" value="{{ $settings['portal_tagline'] }}" class="th-input" required>
                    </div>
                    <div class="th-field">
                        <label class="th-label">Nigeria Labour Act Retention (Years)</label>
                        <input type="number" name="retention_years" value="{{ $settings['retention_years'] }}" min="3" max="15" class="th-input" required>
                        <div class="th-help">Minimum 3 years post-termination per Nigerian Labour Act.</div>
                    </div>
                    <div class="th-field">
                        <label class="th-label">Data Protection Officer (DPO)</label>
                        <input type="text" name="dpo_name" value="{{ $settings['dpo_name'] }}" class="th-input" required>
                    </div>
                    <div class="th-field">
                        <label class="th-label">DPO Contact Email</label>
                        <input type="email" name="dpo_email" value="{{ $settings['dpo_email'] }}" class="th-input" required>
                    </div>
                    <div class="th-field">
                        <label class="th-label">DPO Telephone</label>
                        <input type="text" name="dpo_phone" value="{{ $settings['dpo_phone'] }}" class="th-input">
                    </div>
                    <div class="th-field">
                        <label class="th-label">Birthday Auto-Draft Horizon (Days Ahead)</label>
                        <input type="number" name="birthday_draft_days_ahead" value="{{ $settings['birthday_draft_days_ahead'] }}" class="th-input" min="7" max="90">
                    </div>
                    <div class="th-field">
                        <label class="th-label">Scheduled Birthday Dispatch Time (WAT)</label>
                        <input type="time" name="birthday_send_time" value="{{ $settings['birthday_send_time'] }}" class="th-input">
                    </div>
                </div>

                <div class="th-alert th-alert-info" style="margin:0;">
                    <div><strong>Mandatory Approval Policy:</strong> Birthday messages are strictly locked behind management approval and can never auto-send without an audit-logged approver.</div>
                </div>

                @perm('settings.manage')
                    <div class="th-row" style="justify-content:flex-end;">
                        <button type="submit" class="th-btn th-btn-primary">Save General Settings</button>
                    </div>
                @endperm
            </div>
        </form>

        <div class="th-card">
            <div class="th-card-header"><h3 class="th-card-title">Account Security &amp; MFA</h3></div>
            <div class="th-card-body th-stack">
                <div class="th-between">
                    <span>Your TOTP MFA Status</span>
                    <span class="th-badge {{ $currentUser->mfa_enabled ? 'th-badge-success' : 'th-badge-warning' }}">
                        {{ $currentUser->mfa_enabled ? 'Active' : 'Not Configured' }}
                    </span>
                </div>
                <p class="th-text-muted" style="margin:0;">Protect administrative access with 6-digit TOTP authenticator verification in line with NDPA GAID safeguards.</p>
                <a href="{{ route('mfa.setup') }}" class="th-btn th-btn-navy">Manage TOTP MFA</a>
            </div>
        </div>
    </div>

<!-- TAB 2: OFFICIAL META WHATSAPP BUSINESS CLOUD API -->
@elseif($tab === 'whatsapp')
    <div class="th-grid th-grid-sidebar" style="align-items:start;">
        <form method="POST" action="{{ route('settings.whatsapp') }}" class="th-card">
            @csrf
            <div class="th-card-header">
                <div>
                    <h2 class="th-card-title">Official Meta WhatsApp Business Cloud API</h2>
                    <div class="th-card-subtitle">Credentials are stored encrypted at rest outside source code. Connections are verified live against Meta Graph API — never simulated.</div>
                </div>
                <span class="th-badge {{ $waConfig['configured'] ? 'th-badge-info' : 'th-badge-warning' }}">
                    {{ $waConfig['configured'] ? 'Credentials Stored' : 'Not Configured' }}
                </span>
            </div>
            <div class="th-card-body th-stack">
                <div class="th-form-grid">
                    <div class="th-field">
                        <label class="th-label">Meta WhatsApp Business Account ID (WABA)</label>
                        <input type="text" name="whatsapp_business_account_id" value="{{ $waConfig['business_account_id'] }}" class="th-input" placeholder="e.g. 104928374651920">
                    </div>
                    <div class="th-field">
                        <label class="th-label">Business Phone Number ID</label>
                        <input type="text" name="whatsapp_phone_number_id" value="{{ $waConfig['phone_number_id'] }}" class="th-input" placeholder="e.g. 109823746519023">
                    </div>
                    <div class="th-field">
                        <label class="th-label">Permanent System User Access Token (Encrypted)</label>
                        <input type="password" name="whatsapp_access_token" class="th-input" placeholder="{{ !empty($waConfig['access_token']) ? '•••••••• (Saved — leave blank to keep)' : 'Paste Meta Graph API token' }}">
                    </div>
                    <div class="th-field">
                        <label class="th-label">Webhook Verify Token (Encrypted)</label>
                        <input type="password" name="whatsapp_verify_token" class="th-input" placeholder="{{ !empty($waConfig['verify_token']) ? '•••••••• (Saved)' : 'Set custom verify token' }}">
                    </div>
                    <div class="th-field">
                        <label class="th-label">Graph API Version</label>
                        <input type="text" name="whatsapp_api_version" value="{{ $waConfig['api_version'] }}" class="th-input">
                    </div>
                    <div class="th-field">
                        <label class="th-label">Daily Tier Recipient Limit</label>
                        <input type="number" name="whatsapp_daily_limit" value="{{ $waConfig['daily_limit'] }}" class="th-input">
                        <div class="th-help">New Meta accounts start at 250 unique recipients/day.</div>
                    </div>
                </div>

                <div style="padding:12px;background:var(--bg-subtle);border:1px solid var(--border-subtle);border-radius:8px;font-size:12.5px;">
                    <strong>Inbound Webhook URL (for STOP opt-out &amp; delivery receipts):</strong><br>
                    <code>{{ url('/webhooks/whatsapp') }}</code>
                </div>

                @perm('integrations.manage')
                    <div class="th-row" style="justify-content:flex-end;">
                        <button type="submit" class="th-btn th-btn-primary">Save WhatsApp Config</button>
                    </div>
                @endperm
            </div>
        </form>

        <div class="th-stack">
            <div class="th-card">
                <div class="th-card-header"><h3 class="th-card-title">Live API Verification</h3></div>
                <div class="th-card-body th-stack">
                    <p class="th-text-muted" style="margin:0;">Runs a real HTTPS check against Meta Graph API using your stored credentials.</p>
                    @perm('integrations.manage')
                        <form method="POST" action="{{ route('settings.whatsapp.test') }}">
                            @csrf
                            <button type="submit" class="th-btn th-btn-navy" style="width:100%;">Test Live Meta Connection</button>
                        </form>
                    @endperm
                </div>
            </div>

            <div class="th-card">
                <div class="th-card-header"><h3 class="th-card-title">WhatsApp Message Templates</h3></div>
                <div class="th-card-body th-stack" style="gap:10px;">
                    @foreach($waTemplates as $tpl)
                        <div style="padding:10px;border:1px solid var(--border-subtle);border-radius:6px;font-size:12px;">
                            <div class="th-between">
                                <strong><code>{{ $tpl->name }}</code></strong>
                                <span class="th-badge th-badge-neutral">{{ ucfirst(str_replace('_', ' ', $tpl->meta_status)) }}</span>
                            </div>
                            <div class="th-text-muted th-mt-1">{{ $tpl->body_preview }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

<!-- TAB 3: TRANSACTIONAL EMAIL (SMTP) -->
@elseif($tab === 'email')
    <div class="th-grid th-grid-sidebar" style="align-items:start;">
        <form method="POST" action="{{ route('settings.email') }}" class="th-card">
            @csrf
            <div class="th-card-header">
                <div>
                    <h2 class="th-card-title">Transactional Email (SMTP) Configuration</h2>
                    <div class="th-card-subtitle">Supports SendGrid, Mailgun, Postmark, Amazon SES, or corporate SMTP with SPF/DKIM/DMARC sender domains.</div>
                </div>
                <span class="th-badge {{ $mailConfig['configured'] ? 'th-badge-info' : 'th-badge-warning' }}">
                    {{ $mailConfig['configured'] ? 'SMTP Configured' : 'Not Configured' }}
                </span>
            </div>
            <div class="th-card-body th-stack">
                <div class="th-form-grid">
                    <div class="th-field">
                        <label class="th-label">SMTP Host</label>
                        <input type="text" name="smtp_host" value="{{ $mailConfig['host'] }}" class="th-input" placeholder="e.g. smtp.sendgrid.net">
                    </div>
                    <div class="th-field">
                        <label class="th-label">SMTP Port</label>
                        <input type="number" name="smtp_port" value="{{ $mailConfig['port'] }}" class="th-input">
                    </div>
                    <div class="th-field">
                        <label class="th-label">SMTP Username</label>
                        <input type="text" name="smtp_username" value="{{ $mailConfig['username'] }}" class="th-input">
                    </div>
                    <div class="th-field">
                        <label class="th-label">SMTP Password / API Key (Encrypted)</label>
                        <input type="password" name="smtp_password" class="th-input" placeholder="{{ !empty($mailConfig['password']) ? '•••••••• (Saved)' : 'Paste SMTP password / API key' }}">
                    </div>
                    <div class="th-field">
                        <label class="th-label">Encryption</label>
                        <select name="smtp_encryption" class="th-select">
                            <option value="tls" {{ $mailConfig['encryption'] === 'tls' ? 'selected' : '' }}>STARTTLS (Port 587)</option>
                            <option value="ssl" {{ $mailConfig['encryption'] === 'ssl' ? 'selected' : '' }}>SSL/TLS (Port 465)</option>
                            <option value="none" {{ $mailConfig['encryption'] === 'none' ? 'selected' : '' }}>None</option>
                        </select>
                    </div>
                    <div class="th-field">
                        <label class="th-label">Default Sender Name *</label>
                        <input type="text" name="mail_from_name" value="{{ $mailConfig['from_name'] }}" class="th-input" required>
                    </div>
                    <div class="th-field th-field-full">
                        <label class="th-label">Default Sender Email *</label>
                        <input type="email" name="mail_from_address" value="{{ $mailConfig['from_address'] }}" class="th-input" required>
                    </div>
                </div>
                @perm('integrations.manage')
                    <div class="th-row" style="justify-content:flex-end;">
                        <button type="submit" class="th-btn th-btn-primary">Save SMTP Configuration</button>
                    </div>
                @endperm
            </div>
        </form>

        <div class="th-card">
            <div class="th-card-header"><h3 class="th-card-title">Live SMTP Connection Test</h3></div>
            <div class="th-card-body th-stack">
                <p class="th-text-muted" style="margin:0;">Attempts a real network socket handshake against the configured SMTP server. Never reports false success.</p>
                @perm('integrations.manage')
                    <form method="POST" action="{{ route('settings.email.test') }}">
                        @csrf
                        <button type="submit" class="th-btn th-btn-navy" style="width:100%;">Run Live SMTP Check</button>
                    </form>
                @endperm
            </div>
        </div>
    </div>

<!-- TAB 4: NDPA PRIVACY, DATA SUBJECT REQUESTS & 72-HOUR BREACH REGISTER -->
@elseif($tab === 'compliance')
    <div class="th-card th-mb-3">
        <div class="th-card-header"><h2 class="th-card-title">TEAMHUB Employee Privacy Notice (NDPA Storage Limitation &amp; Labour Act s. 75)</h2></div>
        <div class="th-card-body" style="font-size:13.5px;color:var(--text-secondary);line-height:1.65;">
            <p style="margin-top:0;"><strong>Lawful Basis &amp; Purpose Limitation:</strong> TEAMHUB processes employee data across <strong>Sol-Taylor Investments Limited</strong>, <strong>Meat Connoisseur Nigeria</strong>, and <strong>WARE LOG CO LTD</strong> under distinct lawful bases per record category (contract performance, statutory obligation, legitimate interest, or explicit consent).</p>
            <p><strong>Category-Specific Data Retention (No Blanket Lock):</strong> In compliance with <strong>Nigeria Labour Act Section 75</strong> and the <strong>NDPA Storage Limitation Principle</strong>, statutory employment &amp; wage particulars are retained for 3 years post-termination, while non-statutory records (optional profile photos, preferred names, celebration/WhatsApp opt-ins, engagement logs) carry shorter periods or immediate erasure on withdrawal of consent.</p>
            <p style="margin-bottom:0;"><strong>Data Protection Officer (DPO):</strong> {{ $settings['dpo_name'] }} · <a href="mailto:{{ $settings['dpo_email'] }}">{{ $settings['dpo_email'] }}</a> · {{ $settings['dpo_phone'] }}</p>
        </div>
    </div>

    <!-- Granular Record-Category Retention Schedule -->
    <div class="th-card th-mb-3">
        <div class="th-card-header">
            <div>
                <h3 class="th-card-title">Record-Category Retention Schedule</h3>
                <div class="th-card-subtitle">Distinguishes statutory Labour Act s. 75 &amp; Tax/NITF obligations from NDPA consent-based and short-lived operational records.</div>
            </div>
        </div>
        <div class="th-table-wrap">
            <table class="th-table">
                <thead>
                    <tr>
                        <th>Record Category</th>
                        <th>Lawful Basis &amp; Reference</th>
                        <th>Retention Window</th>
                        <th>Erasure Rule</th>
                        @perm('compliance.manage')<th>Configure (Days)</th>@endperm
                    </tr>
                </thead>
                <tbody>
                    @foreach($retentionPolicies as $pol)
                        <tr>
                            <td>
                                <strong>{{ $pol->category_name }}</strong>
                                <div class="th-text-muted" style="font-size:11.5px;">{{ $pol->description }}</div>
                            </td>
                            <td style="font-size:12.5px;">
                                <strong>{{ $pol->legal_basis }}</strong>
                                <div class="th-text-muted">{{ $pol->statutory_reference }}</div>
                            </td>
                            <td class="tabular"><strong>{{ $pol->human_duration }}</strong></td>
                            <td>
                                <span class="th-badge {{ $pol->blocks_erasure_during_period ? 'th-badge-warning' : 'th-badge-success' }}">
                                    {{ $pol->blocks_erasure_during_period ? 'Statutory Hold During Window' : 'Erasable Immediately on Request' }}
                                </span>
                            </td>
                            @perm('compliance.manage')
                                <td>
                                    <form method="POST" action="{{ route('settings.retention.update', $pol->id) }}" class="th-row" style="gap:6px;flex-wrap:nowrap;">
                                        @csrf @method('PUT')
                                        <input type="number" name="retention_days" value="{{ $pol->retention_days }}" min="0" max="7300" class="th-input tabular" style="width:86px;min-height:32px;height:32px;padding:4px 8px;">
                                        <input type="hidden" name="blocks_erasure_during_period" value="{{ $pol->blocks_erasure_during_period ? '1' : '0' }}">
                                        <button type="submit" class="th-btn th-btn-secondary th-btn-sm">Save</button>
                                    </form>
                                </td>
                            @endperm
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="th-grid th-grid-2">
        <!-- Data Subject Requests -->
        <div class="th-card">
            <div class="th-card-header">
                <h3 class="th-card-title">Data Subject Requests (Access / Correction / Erasure)</h3>
                <button type="button" class="th-btn th-btn-primary th-btn-sm" data-modal-open="modal-new-dsr">Log DSR</button>
            </div>
            <div class="th-card-body th-stack">
                @forelse($dsrs as $dsr)
                    <div style="padding:12px;border:1px solid var(--border-subtle);border-radius:8px;">
                        <div class="th-between">
                            <div>
                                <strong>{{ $dsr->person?->full_name }} — {{ strtoupper($dsr->request_type) }}</strong>
                                <span class="th-badge th-badge-neutral" style="margin-left:6px;font-size:10.5px;">{{ str_replace('_', ' ', $dsr->record_category ?? 'all_records') }}</span>
                            </div>
                            <span class="th-badge {{ $dsr->status === 'completed' ? 'th-badge-success' : ($dsr->status === 'blocked_retention' ? 'th-badge-danger' : 'th-badge-warning') }}">
                                {{ ucfirst(str_replace('_', ' ', $dsr->status)) }}
                            </span>
                        </div>
                        <p class="th-text-muted" style="margin:6px 0;">{{ $dsr->description }}</p>
                        @if($dsr->retention_check_notes)
                            <div style="font-size:12px;color:{{ $dsr->status === 'blocked_retention' ? '#991B1B' : '#1E40AF' }};background:{{ $dsr->status === 'blocked_retention' ? '#FEF2F2' : '#EFF6FF' }};padding:8px;border-radius:6px;margin-bottom:8px;">{{ $dsr->retention_check_notes }}</div>
                        @endif
                        @perm('compliance.manage')
                            @if(!in_array($dsr->status, ['completed', 'blocked_retention', 'rejected']))
                                <form method="POST" action="{{ route('settings.dsr.resolve', $dsr->id) }}" class="th-row" style="gap:6px;">
                                    @csrf @method('PUT')
                                    <input type="hidden" name="status" value="completed">
                                    <button type="submit" class="th-btn th-btn-navy th-btn-sm">Execute Category-Scoped Action</button>
                                </form>
                            @endif
                        @endperm
                    </div>
                @empty
                    <div class="th-empty">No Data Subject Requests logged.</div>
                @endforelse
            </div>
        </div>

        <!-- 72-Hour NDPC Breach Incident Register -->
        <div class="th-card">
            <div class="th-card-header">
                <h3 class="th-card-title">Breach Incident Register (72h NDPC Rule)</h3>
                @perm('compliance.manage')
                    <button type="button" class="th-btn th-btn-danger th-btn-sm" data-modal-open="modal-new-breach">Log Incident</button>
                @endperm
            </div>
            <div class="th-card-body th-stack">
                @forelse($breaches as $br)
                    <div style="padding:12px;border:1px solid var(--border-subtle);border-radius:8px;">
                        <div class="th-between">
                            <strong>{{ $br->title }}</strong>
                            <span class="th-badge {{ $br->severity === 'critical' || $br->severity === 'high' ? 'th-badge-danger' : 'th-badge-info' }}">
                                {{ ucfirst($br->severity) }} · {{ ucfirst($br->status) }}
                            </span>
                        </div>
                        <div class="th-text-muted th-mt-1">
                            Discovered: {{ $br->discovered_at->format('d M Y H:i') }} · <strong>72h NDPC Deadline: {{ $br->ndpc_deadline_at->format('d M Y H:i') }}</strong>
                        </div>
                        <p style="font-size:12.5px;margin:6px 0 0;color:var(--text-secondary);">{{ $br->description }}</p>
                    </div>
                @empty
                    <div class="th-empty">No breach incidents recorded.</div>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Modal: Log DSR -->
    <div class="th-modal-backdrop" id="modal-new-dsr">
        <div class="th-modal">
            <div class="th-modal-header"><h3 class="th-card-title">Log NDPA Data Subject Request</h3><button type="button" class="th-btn th-btn-ghost th-btn-sm" data-modal-close>&times;</button></div>
            <div class="th-modal-body">
                <form method="POST" action="{{ route('settings.dsr.store') }}" class="th-stack">
                    @csrf
                    <div class="th-field"><label class="th-label">Employee / Former Employee *</label><select name="person_id" class="th-select" required>@foreach($people as $p)<option value="{{ $p->id }}">{{ $p->full_name }}</option>@endforeach</select></div>
                    <div class="th-form-grid">
                        <div class="th-field">
                            <label class="th-label">Request Type *</label>
                            <select name="request_type" class="th-select">
                                <option value="access">Right of Access (Data Copy)</option>
                                <option value="correction">Right of Rectification / Correction</option>
                                <option value="erasure">Right to Erasure (Category-Evaluated)</option>
                            </select>
                        </div>
                        <div class="th-field">
                            <label class="th-label">Record Category *</label>
                            <select name="record_category" class="th-select">
                                <option value="all_records">All Records (Selective Erasure)</option>
                                @foreach($retentionPolicies as $pol)
                                    <option value="{{ $pol->category_key }}">{{ $pol->category_name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="th-field"><label class="th-label">Request Details *</label><textarea name="description" class="th-textarea" rows="3" required></textarea></div>
                    <div class="th-row" style="justify-content:flex-end;"><button type="submit" class="th-btn th-btn-primary">Submit DSR</button></div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal: Log Breach -->
    <div class="th-modal-backdrop" id="modal-new-breach">
        <div class="th-modal">
            <div class="th-modal-header"><h3 class="th-card-title">Record NDPA Security / Breach Incident</h3><button type="button" class="th-btn th-btn-ghost th-btn-sm" data-modal-close>&times;</button></div>
            <div class="th-modal-body">
                <form method="POST" action="{{ route('settings.breaches.store') }}" class="th-stack">
                    @csrf
                    <div class="th-field"><label class="th-label">Incident Title *</label><input type="text" name="title" class="th-input" required></div>
                    <div class="th-form-grid">
                        <div class="th-field">
                            <label class="th-label">Severity *</label>
                            <select name="severity" class="th-select"><option value="low">Low</option><option value="medium">Medium</option><option value="high">High</option><option value="critical">Critical</option></select>
                        </div>
                        <div class="th-field"><label class="th-label">Affected Staff Count *</label><input type="number" name="affected_staff_count" value="0" min="0" class="th-input" required></div>
                        <div class="th-field">
                            <label class="th-label">Company Scope</label>
                            <select name="company_id" class="th-select"><option value="">Group-Wide</option>@foreach($companies as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select>
                        </div>
                        <div class="th-field"><label class="th-label">Discovered At *</label><input type="datetime-local" name="discovered_at" value="{{ now()->format('Y-m-d\TH:i') }}" class="th-input" required></div>
                    </div>
                    <div class="th-field"><label class="th-label">Incident Description *</label><textarea name="description" class="th-textarea" rows="3" required></textarea></div>
                    <div class="th-field"><label class="th-label">Mitigation Measures</label><textarea name="mitigation_measures" class="th-textarea" rows="2"></textarea></div>
                    <div class="th-row" style="justify-content:flex-end;"><button type="submit" class="th-btn th-btn-danger">Log Incident &amp; Start 72h Clock</button></div>
                </form>
            </div>
        </div>
    </div>

<!-- TAB 5: AUDIT LOGS -->
@elseif($tab === 'audit')
    <div class="th-card">
        <div class="th-card-header">
            <div>
                <h2 class="th-card-title">Security &amp; Administrative Audit Trail</h2>
                <div class="th-card-subtitle">Immutable record of logins, approvals, exports, document downloads, and permission changes.</div>
            </div>
        </div>
        <div class="th-table-wrap">
            <table class="th-table">
                <thead><tr><th>Timestamp (WAT)</th><th>User</th><th>Company</th><th>Action</th><th>Description</th><th>IP</th></tr></thead>
                <tbody>
                    @foreach($auditLogs as $log)
                        <tr>
                            <td class="tabular">{{ $log->created_at?->format('d M Y, H:i:s') }}</td>
                            <td>{{ $log->user?->name ?? 'System / Guest' }}</td>
                            <td>{{ $log->company?->short_name ?? 'Group' }}</td>
                            <td><code>{{ $log->action }}</code></td>
                            <td>{{ $log->description }}</td>
                            <td class="tabular th-text-muted">{{ $log->ip_address }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

<!-- TAB 6: DATABASE BACKUPS -->
@elseif($tab === 'backups')
    <div class="th-card">
        <div class="th-card-header">
            <div>
                <h2 class="th-card-title">Database Backup Monitoring</h2>
                <div class="th-card-subtitle">Encrypted/private snapshots stored outside web root (`storage/app/private/backups/`). Daily automated schedule runs at 02:00 WAT.</div>
            </div>
            @perm('backups.manage')
                <form method="POST" action="{{ route('settings.backups.run') }}">
                    @csrf
                    <button type="submit" class="th-btn th-btn-primary">
                        <i data-lucide="database-backup"></i> Run Backup Now
                    </button>
                </form>
            @endperm
        </div>
        <div class="th-table-wrap">
            <table class="th-table">
                <thead><tr><th>Backup Archive</th><th>Driver</th><th>Size</th><th>Status</th><th>Created By</th><th>Timestamp</th><th>Action</th></tr></thead>
                <tbody>
                    @forelse($backups as $bk)
                        <tr>
                            <td><code>{{ $bk->filename }}</code><div class="th-text-muted">{{ $bk->notes }}</div></td>
                            <td>{{ strtoupper($bk->driver) }}</td>
                            <td class="tabular">{{ number_format($bk->file_size / 1024, 1) }} KB</td>
                            <td><span class="th-badge {{ $bk->status === 'completed' ? 'th-badge-success' : 'th-badge-danger' }}">{{ ucfirst($bk->status) }}</span></td>
                            <td>{{ $bk->creator?->name ?? 'Scheduler' }}</td>
                            <td class="tabular">{{ $bk->created_at?->format('d M Y, H:i') }}</td>
                            <td>
                                @if($bk->status === 'completed')
                                    <a href="{{ route('settings.backups.download', $bk->id) }}" class="th-btn th-btn-secondary th-btn-sm">Download</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="th-empty">No backups have been executed yet. Click "Run Backup Now" to create your first snapshot.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endif
@endsection
