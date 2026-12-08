@extends('layouts.guest')

@section('title', 'Reset Password')

@section('content')
<div style="min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px;background:var(--bg-canvas);">
    <div class="th-auth-card">
        <img src="{{ asset('images/teamhub-logo.svg') }}" alt="TEAMHUB" style="height:36px;margin-bottom:20px;">
        <h2 style="font-size:20px;font-weight:700;">Password Recovery</h2>
        <p class="th-text-muted" style="margin:6px 0 18px;">Enter your corporate email address to log a password recovery request.</p>

        @if(session('status'))
            <div class="th-alert th-alert-success">{{ session('status') }}</div>
        @endif

        <form method="POST" action="{{ route('password.email') }}" class="th-stack">
            @csrf
            <div class="th-field">
                <label for="email" class="th-label">Work Email Address</label>
                <input type="email" id="email" name="email" class="th-input" required autofocus>
            </div>
            <button type="submit" class="th-btn th-btn-navy" style="width:100%;">Submit Recovery Request</button>
            <a href="{{ route('login') }}" class="th-btn th-btn-secondary" style="width:100%;">Back to Sign In</a>
        </form>
    </div>
</div>
@endsection
