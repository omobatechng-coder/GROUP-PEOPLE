@extends('layouts.app')

@section('title', 'Settings & Integrations')
@section('page_title', 'Settings & Integrations')
@section('breadcrumbs')
    <span>Settings</span> <span>/</span> <span>{{ ucfirst($tab) }}</span>
@endsection

@section('content')
@php
    $settingTabs = [
        'integrations' => 'Integration Status',
        'whatsapp' => 'WhatsApp',
        'sms' => 'SMS Gateway',
        'email' => 'Email (SMTP)',
        'general' => 'General & Security',
        'compliance' => 'NDPA & Retention',
        'audit' => 'Audit Logs',
        'backups' => 'Backups',
    ];

    $statusBadge = function (string $state): array {
        return match ($state) {
            'direct_ready' => ['Ready (Direct App)', 'th-badge-success'],
            'delivery_verified' => ['Delivery test successful', 'th-badge-success'],
            'verified' => ['Connection verified', 'th-badge-success'],
            'failed' => ['Connection failed', 'th-badge-danger'],
            'incomplete' => ['Configuration incomplete', 'th-badge-warning'],
            'configured_untested' => ['Configured (not tested)', 'th-badge-info'],
            default => ['Not configured', 'th-badge-neutral'],
        };
    };
@endphp

<div class="th-between th-mb-2">
    <div class="th-tabs" style="margin-bottom:0;flex:1;">
        @foreach($settingTabs as $key => $label)
            <a href="{{ route('settings.index', ['tab' => $key]) }}" class="th-tab {{ $tab === $key ? 'active' : '' }}">{{ $label }}</a>
        @endforeach
    </div>
    @perm('users.manage')
        <a href="{{ route('users.index') }}" class="th-btn th-btn-secondary th-btn-sm" style="margin-left:10px;">
            <i data-lucide="shield-check"></i> User Access
        </a>
    @endperm
</div>

<!-- TAB 0: INTEGRATION STATUS OVERVIEW -->
@if($tab === 'integrations')
    @php
        [$waLabel, $waCls] = $statusBadge($waConfig['state']);
        [$smsLabel, $smsCls] = $statusBadge($smsConfig['state']);
        [$mailLabel, $mailCls] = $statusBadge($mailConfig['state']);
    @endphp
    <div class="th-mb-3 th-mt-2">
        <h2 style="font-size:18px;font-weight:700;">Live Integration &amp; System Status</h2>
        <div class="th-text-muted">Honest connection status for each service. Test messages can be triggered directly from any employee's profile.</div>
    </div>

    <div class="th-grid th-grid-2 th-mb-3">
        <!-- WhatsApp Status -->
        <div class="th-card">
            <div class="th-card-header">
                <div>
                    <h3 class="th-card-title">WhatsApp Messaging</h3>
                    <div class="th-card-subtitle">{{ $waConfig['is_direct_app'] ? 'Direct WhatsApp App (Phone / Laptop)' : 'Meta WhatsApp Cloud API' }}</div>
                </div>
                <span class="th-badge {{ $waCls }}">{{ $waLabel }}</span>
            </div>
            <div class="th-card-body th-stack">
                @if($waConfig['is_direct_app'])
                    <div class="th-text-muted">
                        Uses WhatsApp directly on your phone or laptop (<code>wa.me</code>) — <strong>no Meta API setup needed</strong>. Messages are pre-filled and logged in TEAMHUB.
                    </div>
                @else
                    <div class="th-text-muted">
                        Phone Number ID: <strong>{{ $waConfig['phone_number_id'] ?: 'Not set' }}</strong> ·
                        Access Token: <strong>{{ $waConfig['has_access_token'] ? 'Stored (Encrypted)' : 'Not set' }}</strong>
                    </div>
                @endif
                <div class="th-row">
                    <a href="{{ route('settings.index', ['tab' => 'whatsapp']) }}" class="th-btn th-btn-secondary th-btn-sm">Configure</a>
                    @perm('integrations.manage')
                        <form method="POST" action="{{ route('settings.whatsapp.test') }}">
                            @csrf <input type="hidden" name="return_tab" value="integrations">
                            <button type="submit" class="th-btn th-btn-navy th-btn-sm">Test Connection</button>
                        </form>
                    @endperm
                </div>
            </div>
        </div>

        <!-- SMS Provider Status -->
        <div class="th-card">
            <div class="th-card-header">
                <div>
                    <h3 class="th-card-title">SMS Provider ({{ strtoupper($smsConfig['provider']) }})</h3>
                    <div class="th-card-subtitle">Independent Nigerian / Global SMS Gateway</div>
                </div>
                <span class="th-badge {{ $smsCls }}">{{ $smsLabel }}</span>
            </div>
            <div class="th-card-body th-stack">
                <div class="th-text-muted">
                    Sender ID: <strong>{{ $smsConfig['sender_id'] ?: 'Not set' }}</strong> ·
                    API Key: <strong>{{ $smsConfig['has_api_key'] ? 'Stored (Encrypted)' : 'Not set' }}</strong>
                </div>
                <div class="th-row">
                    <a href="{{ route('settings.index', ['tab' => 'sms']) }}" class="th-btn th-btn-secondary th-btn-sm">Configure</a>
                    @perm('integrations.manage')
                        <form method="POST" action="{{ route('settings.sms.test') }}">
                            @csrf <input type="hidden" name="return_tab" value="integrations">
                            <button type="submit" class="th-btn th-btn-navy th-btn-sm">Test Connection</button>
                        </form>
                    @endperm
                </div>
            </div>
        </div>

        <!-- Database Connection Status -->
        <div class="th-card">
            <div class="th-card-header">
                <div>
                    <h3 class="th-card-title">Database Connection</h3>
                    <div class="th-card-subtitle">Primary relational persistence layer</div>
                </div>
                <span class="th-badge {{ $dbHealth['ok'] ? 'th-badge-success' : 'th-badge-danger' }}">
                    {{ $dbHealth['ok'] ? 'Connection verified' : 'Connection failed' }}
                </span>
            </div>
            <div class="th-card-body">
                <div class="th-text-muted">{{ $dbHealth['message'] }} · Registered Staff: <strong>{{ $people->count() }}</strong> · Companies: <strong>{{ $companies->count() }}</strong></div>
            </div>
        </div>

        <!-- Email (SMTP) Status -->
        <div class="th-card">
            <div class="th-card-header">
                <div>
                    <h3 class="th-card-title">Transactional Email (SMTP)</h3>
                    <div class="th-card-subtitle">Optional corporate email relay</div>
                </div>
                <span class="th-badge {{ $mailCls }}">{{ $mailLabel }}</span>
            </div>
            <div class="th-card-body th-stack">
                <div class="th-text-muted">
                    SMTP Host: <strong>{{ $mailConfig['host'] ?: 'Not set' }}</strong> ·
                    Sender: <strong>{{ $mailConfig['from_address'] }}</strong>
                </div>
                <div class="th-row">
                    <a href="{{ route('settings.index', ['tab' => 'email']) }}" class="th-btn th-btn-secondary th-btn-sm">Configure</a>
                    @perm('integrations.manage')
                        <form method="POST" action="{{ route('settings.email.test') }}">
                            @csrf <input type="hidden" name="return_tab" value="integrations">
                            <button type="submit" class="th-btn th-btn-navy th-btn-sm">Test Connection</button>
                        </form>
                    @endperm
                </div>
            </div>
        </div>
    </div>

    <div class="th-card">
        <div class="th-card-body th-between">
            <div>
                <strong>Send a Live Test Message (WhatsApp or SMS)</strong>
                <div class="th-text-muted">Open any employee's profile to send an editable WhatsApp Test or SMS Test and view live delivery status.</div>
            </div>
            <a href="{{ route('employees.index') }}" class="th-btn th-btn-primary th-btn-sm">Open Staff Directory</a>
        </div>
    </div>

<!-- TAB: WHATSAPP -->
@elseif($tab === 'whatsapp')
    @php [$waLabel, $waCls] = $statusBadge($waConfig['state']); @endphp
    <div class="th-grid th-grid-sidebar th-mt-2" style="align-items:start;">
        <form method="POST" action="{{ route('settings.whatsapp') }}" class="th-card">
            @csrf
            <div class="th-card-header">
                <div>
                    <h2 class="th-card-title">WhatsApp Sending Method</h2>
                    <div class="th-card-subtitle">Use WhatsApp directly on your phone or laptop (zero setup), or optionally connect Meta Cloud API later.</div>
                </div>
                <span class="th-badge {{ $waCls }}">{{ $waLabel }}</span>
            </div>
            <div class="th-card-body th-stack">
                <div class="th-field">
                    <label class="th-label">WhatsApp Mode *</label>
                    <select name="whatsapp_mode" class="th-select">
                        <option value="direct_app" {{ $waConfig['mode'] === 'direct_app' ? 'selected' : '' }}>
                            Direct WhatsApp App (Phone / Laptop — Recommended, No Setup Required)
                        </option>
                        <option value="cloud_api" {{ $waConfig['mode'] === 'cloud_api' ? 'selected' : '' }}>
                            Meta WhatsApp Business Cloud API (Optional Automated Server Sending)
                        </option>
                    </select>
                    <div class="th-help">In <strong>Direct WhatsApp App</strong> mode, clicking Send WhatsApp immediately opens WhatsApp on your phone, desktop app, or WhatsApp Web with the staff number and message pre-filled.</div>
                </div>

                <div style="border-top:1px solid var(--border-subtle);padding-top:14px;">
                    <div style="font-size:12.5px;font-weight:700;color:var(--text-secondary);margin-bottom:10px;">Optional: Meta WhatsApp Cloud API Credentials (Only needed if using Cloud API mode)</div>
                    <div class="th-form-grid">
                        <div class="th-field">
                            <label class="th-label">Meta WhatsApp Business Account ID</label>
                            <input type="text" name="whatsapp_business_account_id" value="{{ $waConfig['business_account_id'] }}" class="th-input" placeholder="WABA ID">
                        </div>
                        <div class="th-field">
                            <label class="th-label">WhatsApp Phone Number ID</label>
                            <input type="text" name="whatsapp_phone_number_id" value="{{ $waConfig['phone_number_id'] }}" class="th-input" placeholder="Phone Number ID">
                        </div>
                        <div class="th-field">
                            <label class="th-label">Permanent Access Token (Encrypted)</label>
                            <input type="password" name="whatsapp_access_token" class="th-input" autocomplete="new-password" placeholder="{{ $waConfig['has_access_token'] ? '•••••••• (Saved — leave blank to keep)' : 'Paste Meta Graph API token' }}">
                        </div>
                        <div class="th-field">
                            <label class="th-label">Webhook Verification Token (Encrypted)</label>
                            <input type="password" name="whatsapp_verify_token" class="th-input" autocomplete="new-password" placeholder="{{ $waConfig['has_verify_token'] ? '•••••••• (Saved)' : 'Set webhook verify token' }}">
                        </div>
                        <div class="th-field">
                            <label class="th-label">API Version</label>
                            <input type="text" name="whatsapp_api_version" value="{{ $waConfig['api_version'] }}" class="th-input">
                        </div>
                        <div class="th-field">
                            <label class="th-label">Daily Recipient Limit</label>
                            <input type="number" name="whatsapp_daily_limit" value="{{ $waConfig['daily_limit'] }}" class="th-input">
                        </div>
                    </div>
                </div>

                <div style="padding:12px;background:var(--bg-subtle);border:1px solid var(--border-subtle);border-radius:8px;font-size:12.5px;">
                    <strong>Meta Webhook Callback URL (Only for Cloud API Mode):</strong><br>
                    <code>{{ url('/webhooks/whatsapp') }}</code>
                </div>

                @perm('integrations.manage')
                    <div class="th-row" style="justify-content:flex-end;">
                        <button type="submit" class="th-btn th-btn-primary">Save WhatsApp Settings</button>
                    </div>
                @endperm
            </div>
        </form>

        <div class="th-card">
            <div class="th-card-header"><h3 class="th-card-title">Status &amp; Test</h3></div>
            <div class="th-card-body th-stack">
                @if($waConfig['is_direct_app'])
                    <p class="th-text-muted" style="margin:0;">Direct WhatsApp App mode is ready right now. Open any employee in <strong>Staff</strong> and click <strong>Send WhatsApp Test</strong> or <strong>Send WhatsApp Message</strong>.</p>
                @else
                    <p class="th-text-muted" style="margin:0;">Verifies your Phone Number ID and Access Token directly against Meta Graph API.</p>
                @endif
                @perm('integrations.manage')
                    <form method="POST" action="{{ route('settings.whatsapp.test') }}">
                        @csrf
                        <button type="submit" class="th-btn th-btn-navy" style="width:100%;">Verify WhatsApp Mode</button>
                    </form>
                @endperm
            </div>
        </div>
    </div>

<!-- TAB: SMS GATEWAY (INDEPENDENT FROM WHATSAPP) -->
@elseif($tab === 'sms')
    @php [$smsLabel, $smsCls] = $statusBadge($smsConfig['state']); @endphp
    <div class="th-grid th-grid-sidebar th-mt-2" style="align-items:start;">
        <form method="POST" action="{{ route('settings.sms') }}" class="th-card">
            @csrf
            <div class="th-card-header">
                <div>
                    <h2 class="th-card-title">SMS Gateway Configuration</h2>
                    <div class="th-card-subtitle">Adapter-based SMS delivery independent from WhatsApp. Supports Termii (Nigerian mobile numbers) and custom HTTP gateways.</div>
                </div>
                <span class="th-badge {{ $smsCls }}">{{ $smsLabel }}</span>
            </div>
            <div class="th-card-body th-stack">
                <div class="th-form-grid">
                    <div class="th-field">
                        <label class="th-label">SMS Provider *</label>
                        <select name="sms_provider" class="th-select">
                            @foreach($smsProviders as $pKey => $pLabel)
                                <option value="{{ $pKey }}" {{ $smsConfig['provider'] === $pKey ? 'selected' : '' }}>{{ $pLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="th-field">
                        <label class="th-label">Sender ID *</label>
                        <input type="text" name="sms_sender_id" value="{{ $smsConfig['sender_id'] }}" class="th-input" placeholder="e.g. TEAMHUB" maxlength="32">
                    </div>
                    <div class="th-field">
                        <label class="th-label">API Key (Encrypted) *</label>
                        <input type="password" name="sms_api_key" class="th-input" autocomplete="new-password" placeholder="{{ $smsConfig['has_api_key'] ? '•••••••• (Saved — leave blank to keep)' : 'Paste provider API key' }}">
                    </div>
                    <div class="th-field">
                        <label class="th-label">Termii Channel</label>
                        <select name="sms_termii_channel" class="th-select">
                            <option value="generic" {{ $smsConfig['termii_channel'] === 'generic' ? 'selected' : '' }}>Generic</option>
                            <option value="dnd" {{ $smsConfig['termii_channel'] === 'dnd' ? 'selected' : '' }}>DND (Nigerian DND-Bypass)</option>
                        </select>
                    </div>
                    <div class="th-field th-field-full">
                        <label class="th-label">Provider API Base Endpoint</label>
                        <input type="url" name="sms_endpoint" value="{{ $smsConfig['endpoint'] }}" class="th-input" placeholder="https://v3.api.termii.com">
                    </div>
                </div>

                <div style="padding:12px;background:var(--bg-subtle);border:1px solid var(--border-subtle);border-radius:8px;font-size:12.5px;">
                    <strong>SMS Delivery Receipt (DLR) Callback URL:</strong><br>
                    <code>{{ url('/webhooks/sms') }}</code>
                </div>

                @perm('integrations.manage')
                    <div class="th-row" style="justify-content:flex-end;">
                        <button type="submit" class="th-btn th-btn-primary">Save SMS Configuration</button>
                    </div>
                @endperm
            </div>
        </form>

        <div class="th-card">
            <div class="th-card-header"><h3 class="th-card-title">SMS Connection Test</h3></div>
            <div class="th-card-body th-stack">
                <p class="th-text-muted" style="margin:0;">Verifies API key and account connectivity with your selected SMS provider.</p>
                @perm('integrations.manage')
                    <form method="POST" action="{{ route('settings.sms.test') }}">
                        @csrf
                        <button type="submit" class="th-btn th-btn-navy" style="width:100%;">Test SMS Connection</button>
                    </form>
                @endperm
            </div>
        </div>
    </div>

<!-- TAB: EMAIL (SMTP) -->
@elseif($tab === 'email')
    @php [$mailLabel, $mailCls] = $statusBadge($mailConfig['state']); @endphp
    <div class="th-grid th-grid-sidebar th-mt-2" style="align-items:start;">
        <form method="POST" action="{{ route('settings.email') }}" class="th-card">
            @csrf
            <div class="th-card-header">
                <div>
                    <h2 class="th-card-title">Transactional Email (SMTP)</h2>
                    <div class="th-card-subtitle">Optional SMTP relay for email notices and birthday greetings.</div>
                </div>
                <span class="th-badge {{ $mailCls }}">{{ $mailLabel }}</span>
            </div>
            <div class="th-card-body th-stack">
                <div class="th-form-grid">
                    <div class="th-field"><label class="th-label">SMTP Host</label><input type="text" name="smtp_host" value="{{ $mailConfig['host'] }}" class="th-input" placeholder="e.g. smtp.sendgrid.net"></div>
                    <div class="th-field"><label class="th-label">SMTP Port</label><input type="number" name="smtp_port" value="{{ $mailConfig['port'] }}" class="th-input"></div>
                    <div class="th-field"><label class="th-label">SMTP Username</label><input type="text" name="smtp_username" value="{{ $mailConfig['username'] }}" class="th-input"></div>
                    <div class="th-field"><label class="th-label">SMTP Password (Encrypted)</label><input type="password" name="smtp_password" class="th-input" autocomplete="new-password" placeholder="{{ $mailConfig['has_password'] ? '•••••••• (Saved)' : 'Paste SMTP password' }}"></div>
                    <div class="th-field">
                        <label class="th-label">Encryption</label>
                        <select name="smtp_encryption" class="th-select">
                            <option value="tls" {{ $mailConfig['encryption'] === 'tls' ? 'selected' : '' }}>STARTTLS (587)</option>
                            <option value="ssl" {{ $mailConfig['encryption'] === 'ssl' ? 'selected' : '' }}>SSL/TLS (465)</option>
                            <option value="none" {{ $mailConfig['encryption'] === 'none' ? 'selected' : '' }}>None</option>
                        </select>
                    </div>
                    <div class="th-field"><label class="th-label">Sender Name *</label><input type="text" name="mail_from_name" value="{{ $mailConfig['from_name'] }}" class="th-input" required></div>
                    <div class="th-field th-field-full"><label class="th-label">Sender Email *</label><input type="email" name="mail_from_address" value="{{ $mailConfig['from_address'] }}" class="th-input" required></div>
                </div>
                @perm('integrations.manage')
                    <div class="th-row" style="justify-content:flex-end;"><button type="submit" class="th-btn th-btn-primary">Save SMTP Settings</button></div>
                @endperm
            </div>
        </form>

        <div class="th-card">
            <div class="th-card-header"><h3 class="th-card-title">SMTP Connection Test</h3></div>
            <div class="th-card-body th-stack">
                @perm('integrations.manage')
                    <form method="POST" action="{{ route('settings.email.test') }}">
                        @csrf
                        <button type="submit" class="th-btn th-btn-navy" style="width:100%;">Test SMTP Connection</button>
                    </form>
                @endperm
            </div>
        </div>
    </div>

<!-- TAB: GENERAL & SECURITY -->
@elseif($tab === 'general')
    <div class="th-grid th-grid-sidebar th-mt-2" style="align-items:start;">
        <form method="POST" action="{{ route('settings.general') }}" class="th-card">
            @csrf
            <div class="th-card-header"><h2 class="th-card-title">Portal Identity, DPO &amp; Birthday Rules</h2></div>
            <div class="th-card-body th-stack">
                <div class="th-form-grid">
                    <div class="th-field"><label class="th-label">Portal Name</label><input type="text" name="portal_name" value="{{ $settings['portal_name'] }}" class="th-input" required></div>
                    <div class="th-field"><label class="th-label">Tagline</label><input type="text" name="portal_tagline" value="{{ $settings['portal_tagline'] }}" class="th-input" required></div>
                    <div class="th-field"><label class="th-label">Labour Act s. 75 Retention (Years)</label><input type="number" name="retention_years" value="{{ $settings['retention_years'] }}" min="3" max="15" class="th-input" required></div>
                    <div class="th-field"><label class="th-label">Data Protection Officer</label><input type="text" name="dpo_name" value="{{ $settings['dpo_name'] }}" class="th-input" required></div>
                    <div class="th-field"><label class="th-label">DPO Email</label><input type="email" name="dpo_email" value="{{ $settings['dpo_email'] }}" class="th-input" required></div>
                    <div class="th-field"><label class="th-label">DPO Phone</label><input type="text" name="dpo_phone" value="{{ $settings['dpo_phone'] }}" class="th-input"></div>
                    <div class="th-field"><label class="th-label">Birthday Draft Horizon (Days)</label><input type="number" name="birthday_draft_days_ahead" value="{{ $settings['birthday_draft_days_ahead'] }}" class="th-input" min="7" max="90"></div>
                    <div class="th-field"><label class="th-label">Birthday Send Time (WAT)</label><input type="time" name="birthday_send_time" value="{{ $settings['birthday_send_time'] }}" class="th-input"></div>
                </div>
                @perm('settings.manage')
                    <div class="th-row" style="justify-content:flex-end;"><button type="submit" class="th-btn th-btn-primary">Save Settings</button></div>
                @endperm
            </div>
        </form>

        <div class="th-card">
            <div class="th-card-header"><h3 class="th-card-title">Owner Security &amp; MFA</h3></div>
            <div class="th-card-body th-stack">
                <div class="th-between">
                    <span>TOTP Multi-Factor Auth</span>
                    <span class="th-badge {{ $currentUser->mfa_enabled ? 'th-badge-success' : 'th-badge-warning' }}">{{ $currentUser->mfa_enabled ? 'Enabled' : 'Off' }}</span>
                </div>
                <a href="{{ route('mfa.setup') }}" class="th-btn th-btn-navy">Manage TOTP MFA</a>
                @perm('users.manage')
                    <a href="{{ route('users.index') }}" class="th-btn th-btn-secondary">Manage User Access</a>
                @endperm
            </div>
        </div>
    </div>

<!-- TAB: NDPA & RETENTION -->
@elseif($tab === 'compliance')
    <div class="th-card th-mb-3 th-mt-2">
        <div class="th-card-header"><h2 class="th-card-title">Record-Category Retention Schedule (Labour Act s. 75 &amp; NDPA)</h2></div>
        <div class="th-table-wrap">
            <table class="th-table">
                <thead>
                    <tr>
                        <th>Record Category</th>
                        <th>Lawful Basis &amp; Reference</th>
                        <th>Retention Window</th>
                        <th>Erasure Rule</th>
                        @perm('compliance.manage')<th>Days</th>@endperm
                    </tr>
                </thead>
                <tbody>
                    @foreach($retentionPolicies as $pol)
                        <tr>
                            <td><strong>{{ $pol->category_name }}</strong><div class="th-text-muted" style="font-size:11.5px;">{{ $pol->description }}</div></td>
                            <td style="font-size:12.5px;"><strong>{{ $pol->legal_basis }}</strong><div class="th-text-muted">{{ $pol->statutory_reference }}</div></td>
                            <td class="tabular"><strong>{{ $pol->human_duration }}</strong></td>
                            <td><span class="th-badge {{ $pol->blocks_erasure_during_period ? 'th-badge-warning' : 'th-badge-success' }}">{{ $pol->blocks_erasure_during_period ? 'Statutory Hold' : 'Erasable Immediately' }}</span></td>
                            @perm('compliance.manage')
                                <td>
                                    <form method="POST" action="{{ route('settings.retention.update', $pol->id) }}" class="th-row" style="gap:6px;flex-wrap:nowrap;">
                                        @csrf @method('PUT')
                                        <input type="number" name="retention_days" value="{{ $pol->retention_days }}" min="0" max="7300" class="th-input tabular" style="width:82px;min-height:32px;height:32px;padding:4px 8px;">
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
        <div class="th-card">
            <div class="th-card-header">
                <h3 class="th-card-title">Data Subject Requests</h3>
                @if($people->isNotEmpty())
                    <button type="button" class="th-btn th-btn-primary th-btn-sm" data-modal-open="modal-new-dsr">Log DSR</button>
                @endif
            </div>
            <div class="th-card-body th-stack">
                @forelse($dsrs as $dsr)
                    <div style="padding:12px;border:1px solid var(--border-subtle);border-radius:8px;">
                        <div class="th-between">
                            <strong>{{ $dsr->person?->full_name }} — {{ strtoupper($dsr->request_type) }}</strong>
                            <span class="th-badge {{ $dsr->status === 'completed' ? 'th-badge-success' : ($dsr->status === 'blocked_retention' ? 'th-badge-danger' : 'th-badge-warning') }}">{{ ucfirst(str_replace('_', ' ', $dsr->status)) }}</span>
                        </div>
                        <p class="th-text-muted" style="margin:6px 0;">{{ $dsr->description }}</p>
                        @if($dsr->retention_check_notes)
                            <div style="font-size:12px;padding:8px;border-radius:6px;background:var(--bg-subtle);margin-bottom:8px;">{{ $dsr->retention_check_notes }}</div>
                        @endif
                        @perm('compliance.manage')
                            @if(!in_array($dsr->status, ['completed', 'blocked_retention', 'rejected']))
                                <form method="POST" action="{{ route('settings.dsr.resolve', $dsr->id) }}">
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

        <div class="th-card">
            <div class="th-card-header">
                <h3 class="th-card-title">Breach Incident Register (72h NDPC)</h3>
                @perm('compliance.manage')
                    <button type="button" class="th-btn th-btn-danger th-btn-sm" data-modal-open="modal-new-breach">Log Incident</button>
                @endperm
            </div>
            <div class="th-card-body th-stack">
                @forelse($breaches as $br)
                    <div style="padding:12px;border:1px solid var(--border-subtle);border-radius:8px;">
                        <div class="th-between"><strong>{{ $br->title }}</strong><span class="th-badge th-badge-info">{{ ucfirst($br->severity) }}</span></div>
                        <div class="th-text-muted th-mt-1">72h NDPC Deadline: <strong>{{ $br->ndpc_deadline_at->format('d M Y H:i') }}</strong></div>
                    </div>
                @empty
                    <div class="th-empty">No breach incidents recorded.</div>
                @endforelse
            </div>
        </div>
    </div>

    <div class="th-modal-backdrop" id="modal-new-dsr">
        <div class="th-modal">
            <div class="th-modal-header"><h3 class="th-card-title">Log Data Subject Request</h3><button type="button" class="th-btn th-btn-ghost th-btn-sm" data-modal-close>&times;</button></div>
            <div class="th-modal-body">
                <form method="POST" action="{{ route('settings.dsr.store') }}" class="th-stack">
                    @csrf
                    <div class="th-field"><label class="th-label">Staff Member *</label><select name="person_id" class="th-select" required>@foreach($people as $p)<option value="{{ $p->id }}">{{ $p->full_name }}</option>@endforeach</select></div>
                    <div class="th-form-grid">
                        <div class="th-field"><label class="th-label">Request Type *</label><select name="request_type" class="th-select"><option value="access">Access</option><option value="correction">Correction</option><option value="erasure">Erasure</option></select></div>
                        <div class="th-field"><label class="th-label">Record Category *</label><select name="record_category" class="th-select"><option value="all_records">All Records (Selective)</option>@foreach($retentionPolicies as $pol)<option value="{{ $pol->category_key }}">{{ $pol->category_name }}</option>@endforeach</select></div>
                    </div>
                    <div class="th-field"><label class="th-label">Details *</label><textarea name="description" class="th-textarea" rows="3" required></textarea></div>
                    <div class="th-row" style="justify-content:flex-end;"><button type="submit" class="th-btn th-btn-primary">Submit DSR</button></div>
                </form>
            </div>
        </div>
    </div>

    <div class="th-modal-backdrop" id="modal-new-breach">
        <div class="th-modal">
            <div class="th-modal-header"><h3 class="th-card-title">Log Breach Incident</h3><button type="button" class="th-btn th-btn-ghost th-btn-sm" data-modal-close>&times;</button></div>
            <div class="th-modal-body">
                <form method="POST" action="{{ route('settings.breaches.store') }}" class="th-stack">
                    @csrf
                    <div class="th-field"><label class="th-label">Title *</label><input type="text" name="title" class="th-input" required></div>
                    <div class="th-form-grid">
                        <div class="th-field"><label class="th-label">Severity</label><select name="severity" class="th-select"><option value="low">Low</option><option value="medium">Medium</option><option value="high">High</option><option value="critical">Critical</option></select></div>
                        <div class="th-field"><label class="th-label">Affected Staff</label><input type="number" name="affected_staff_count" value="0" min="0" class="th-input" required></div>
                        <div class="th-field th-field-full"><label class="th-label">Discovered At *</label><input type="datetime-local" name="discovered_at" value="{{ now()->format('Y-m-d\TH:i') }}" class="th-input" required></div>
                    </div>
                    <div class="th-field"><label class="th-label">Description *</label><textarea name="description" class="th-textarea" rows="3" required></textarea></div>
                    <div class="th-row" style="justify-content:flex-end;"><button type="submit" class="th-btn th-btn-danger">Record Incident</button></div>
                </form>
            </div>
        </div>
    </div>

<!-- TAB: AUDIT LOGS -->
@elseif($tab === 'audit')
    <div class="th-card th-mt-2">
        <div class="th-card-header"><h2 class="th-card-title">Audit Logs</h2></div>
        <div class="th-table-wrap">
            <table class="th-table">
                <thead><tr><th>Timestamp (WAT)</th><th>User</th><th>Action</th><th>Description</th><th>IP</th></tr></thead>
                <tbody>
                    @forelse($auditLogs as $log)
                        <tr>
                            <td class="tabular">{{ $log->created_at?->format('d M Y, H:i:s') }}</td>
                            <td>{{ $log->user?->name ?? 'System' }}</td>
                            <td><code>{{ $log->action }}</code></td>
                            <td>{{ $log->description }}</td>
                            <td class="tabular th-text-muted">{{ $log->ip_address }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="th-empty">No audit logs recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

<!-- TAB: BACKUPS -->
@elseif($tab === 'backups')
    <div class="th-card th-mt-2">
        <div class="th-card-header">
            <div>
                <h2 class="th-card-title">Database Backups</h2>
                <div class="th-card-subtitle">Private compressed backups saved outside web root.</div>
            </div>
            @perm('backups.manage')
                <form method="POST" action="{{ route('settings.backups.run') }}">
                    @csrf
                    <button type="submit" class="th-btn th-btn-primary">Run Backup Now</button>
                </form>
            @endperm
        </div>
        <div class="th-table-wrap">
            <table class="th-table">
                <thead><tr><th>Archive</th><th>Driver</th><th>Size</th><th>Status</th><th>Timestamp</th><th>Action</th></tr></thead>
                <tbody>
                    @forelse($backups as $bk)
                        <tr>
                            <td><code>{{ $bk->filename }}</code></td>
                            <td>{{ strtoupper($bk->driver) }}</td>
                            <td class="tabular">{{ number_format($bk->file_size / 1024, 1) }} KB</td>
                            <td><span class="th-badge {{ $bk->status === 'completed' ? 'th-badge-success' : 'th-badge-danger' }}">{{ ucfirst($bk->status) }}</span></td>
                            <td class="tabular">{{ $bk->created_at?->format('d M Y, H:i') }}</td>
                            <td>@if($bk->status === 'completed')<a href="{{ route('settings.backups.download', $bk->id) }}" class="th-btn th-btn-secondary th-btn-sm">Download</a>@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="th-empty">No backups created yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endif
@endsection
