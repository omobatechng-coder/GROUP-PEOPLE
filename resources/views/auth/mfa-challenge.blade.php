@extends('layouts.guest')

@section('title', 'Two-Factor Verification')

@section('content')
<div style="min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px;background:var(--bg-canvas);">
    <div class="th-auth-card">
        <img src="{{ asset('images/teamhub-logo.svg') }}" alt="TEAMHUB" style="height:36px;margin-bottom:20px;">
        <h2 style="font-size:20px;font-weight:700;">Multi-Factor Verification</h2>
        <p class="th-text-muted" style="margin:6px 0 18px;">Enter the 6-digit code from your authenticator app for <strong>{{ $user->email }}</strong>.</p>

        @if($errors->any())
            <div class="th-alert th-alert-danger">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('mfa.verify') }}" class="th-stack">
            @csrf
            <div class="th-field">
                <label for="code" class="th-label">6-Digit Authenticator Code</label>
                <input type="text" id="code" name="code" class="th-input tabular" placeholder="000000" maxlength="6" required autofocus style="font-size:18px;letter-spacing:0.25em;text-align:center;">
            </div>
            <button type="submit" class="th-btn th-btn-navy" style="width:100%;">Verify &amp; Continue</button>
        </form>
    </div>
</div>
@endsection
