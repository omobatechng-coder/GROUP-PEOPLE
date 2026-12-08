@extends('layouts.app')

@section('title', 'Multi-Factor Authentication')
@section('page_title', 'Security & Multi-Factor Authentication')
@section('breadcrumbs')
    <a href="{{ route('settings.index') }}">Settings</a> <span>/</span> <span>MFA Setup</span>
@endsection

@section('content')
<div class="th-grid th-grid-2">
    <div class="th-card">
        <div class="th-card-header">
            <div>
                <h2 class="th-card-title">Authenticator App (TOTP MFA)</h2>
                <div class="th-card-subtitle">Required security control for privileged TEAMHUB administrators under NDPA/GAID.</div>
            </div>
            <span class="th-badge {{ $user->mfa_enabled ? 'th-badge-success' : 'th-badge-warning' }}">
                {{ $user->mfa_enabled ? 'Enabled' : 'Not Enabled' }}
            </span>
        </div>
        <div class="th-card-body">
            @if(!$user->mfa_enabled)
                <p style="margin-top:0;color:var(--text-secondary);">Add this secret key to Google Authenticator, Microsoft Authenticator, or Authy, then enter the 6-digit code below to activate MFA.</p>
                <div style="padding:14px;background:var(--bg-subtle);border:1px solid var(--border-subtle);border-radius:8px;margin-bottom:16px;">
                    <div class="th-label" style="margin-bottom:4px;">Manual Setup Secret Key</div>
                    <code style="font-size:15px;font-weight:700;letter-spacing:0.12em;color:var(--navy-900);word-break:break-all;">{{ $secret }}</code>
                    <div class="th-help" style="margin-top:6px;">Provisioning URI: <span style="word-break:break-all;">{{ $uri }}</span></div>
                    @if($demoCurrentCode)
                        <div class="th-alert th-alert-info" style="margin:12px 0 0;">
                            <div><strong>Demo Helper:</strong> Current live TOTP code for testing: <code style="font-size:15px;font-weight:700;">{{ $demoCurrentCode }}</code></div>
                        </div>
                    @endif
                </div>

                <form method="POST" action="{{ route('mfa.enable') }}" class="th-stack">
                    @csrf
                    <div class="th-field">
                        <label for="code" class="th-label">Verify 6-Digit Code</label>
                        <input type="text" id="code" name="code" class="th-input tabular" maxlength="6" placeholder="123456" required>
                    </div>
                    <button type="submit" class="th-btn th-btn-primary">Enable TOTP MFA</button>
                </form>
            @else
                <div class="th-alert th-alert-success">
                    <div>Multi-factor authentication is active on your account (confirmed {{ $user->mfa_confirmed_at?->format('d M Y, H:i') }}).</div>
                </div>
                <form method="POST" action="{{ route('mfa.disable') }}" class="th-stack">
                    @csrf
                    <div class="th-field">
                        <label for="password" class="th-label">Confirm Password to Disable MFA</label>
                        <input type="password" id="password" name="password" class="th-input" required>
                    </div>
                    <button type="submit" class="th-btn th-btn-danger">Disable MFA</button>
                </form>
            @endif
        </div>
    </div>

    <div class="th-card">
        <div class="th-card-header">
            <h2 class="th-card-title">Session &amp; Account Security</h2>
        </div>
        <div class="th-card-body th-stack">
            <div class="th-between" style="padding:10px 0;border-bottom:1px solid var(--border-subtle);">
                <span class="th-text-muted">Signed-in Account</span>
                <strong>{{ $user->email }}</strong>
            </div>
            <div class="th-between" style="padding:10px 0;border-bottom:1px solid var(--border-subtle);">
                <span class="th-text-muted">Assigned Role</span>
                <strong>{{ $user->primaryRoleName() }}</strong>
            </div>
            <div class="th-between" style="padding:10px 0;border-bottom:1px solid var(--border-subtle);">
                <span class="th-text-muted">Session Timeout</span>
                <strong>{{ $user->session_timeout_minutes }} minutes inactivity</strong>
            </div>
            <div class="th-between" style="padding:10px 0;">
                <span class="th-text-muted">Last Login</span>
                <strong>{{ $user->last_login_at?->format('d M Y, H:i') ?? 'Current Session' }} ({{ $user->last_login_ip ?? request()->ip() }})</strong>
            </div>
        </div>
    </div>
</div>
@endsection
