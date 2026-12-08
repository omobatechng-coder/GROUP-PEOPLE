@extends('layouts.guest')

@section('title', 'Activate Portal Account')

@section('content')
<div style="min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px;background:var(--bg-canvas);">
    <div class="th-auth-card">
        <img src="{{ asset('images/teamhub-logo.svg') }}" alt="TEAMHUB" style="height:36px;margin-bottom:20px;">
        <h2 style="font-size:20px;font-weight:700;">Activate Your TEAMHUB Account</h2>
        <p class="th-text-muted" style="margin:6px 0 18px;">Welcome, <strong>{{ $user->name }}</strong> ({{ $user->email }}). Choose a strong password (minimum 10 characters).</p>

        @if($errors->any())
            <div class="th-alert th-alert-danger">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('invitations.accept', $token) }}" class="th-stack">
            @csrf
            <div class="th-field">
                <label for="password" class="th-label">New Password</label>
                <input type="password" id="password" name="password" class="th-input" required minlength="10">
            </div>
            <div class="th-field">
                <label for="password_confirmation" class="th-label">Confirm Password</label>
                <input type="password" id="password_confirmation" name="password_confirmation" class="th-input" required minlength="10">
            </div>
            <button type="submit" class="th-btn th-btn-navy" style="width:100%;">Activate Account</button>
        </form>
    </div>
</div>
@endsection
