@extends('layouts.guest')

@section('title', 'Acknowledgement Confirmed')

@section('content')
<div style="min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px;background:var(--bg-canvas);">
    <div class="th-auth-card" style="max-width:520px;text-align:center;">
        <img src="{{ asset('images/teamhub-logo.svg') }}" alt="TEAMHUB" style="height:38px;margin-bottom:18px;">
        <div style="width:56px;height:56px;border-radius:50%;background:var(--success-bg);color:var(--success-text);display:inline-flex;align-items:center;justify-content:center;margin-bottom:14px;">
            <i data-lucide="check-circle-2" style="width:30px;height:30px;"></i>
        </div>
        <h2 style="font-size:20px;font-weight:700;color:var(--navy-900);">Compliance Acknowledgement Recorded</h2>
        <p class="th-text-muted" style="margin:8px 0 18px;">
            Thank you, <strong>{{ $recipient->person?->full_name }}</strong>. Your receipt and acknowledgement of:
        </p>
        <div style="padding:14px;background:var(--bg-subtle);border:1px solid var(--border-subtle);border-radius:8px;margin-bottom:18px;text-align:left;">
            <strong>{{ $recipient->message?->subject }}</strong>
            <div class="th-text-muted" style="margin-top:4px;">Timestamp: {{ $recipient->acknowledged_at?->format('d M Y, H:i:s') }} WAT</div>
        </div>
        <a href="{{ route('dashboard') }}" class="th-btn th-btn-navy">Return to TEAMHUB</a>
    </div>
</div>
@endsection
