<!DOCTYPE html>
<html>
<body style="font-family:Arial,sans-serif;background:#F4F6F9;padding:24px;color:#0F172A;">
<div style="max-width:600px;margin:0 auto;background:#FFFFFF;border:1px solid #E2E8F0;border-radius:8px;overflow:hidden;">
    <div style="background:{{ $company?->primary_color ?? '#0F1F3D' }};padding:20px 24px;color:#FFFFFF;">
        <div style="font-size:18px;font-weight:700;">{{ $company?->name ?? 'TEAMHUB' }}</div>
        <div style="font-size:11px;opacity:0.85;letter-spacing:1px;">TEAMHUB · ONE TEAM. THREE COMPANIES. ONE HUB.</div>
    </div>
    <div style="padding:24px;">
        <h2 style="margin-top:0;color:#0F1F3D;">{{ $celebration->title }}</h2>
        <div style="white-space:pre-line;line-height:1.65;color:#334155;">{{ $celebration->message_body }}</div>
    </div>
    <div style="padding:14px 24px;background:#F8FAFC;border-top:1px solid #E2E8F0;font-size:11.5px;color:#64748B;">
        Sent via TEAMHUB Central Staff Management Portal ({{ $company?->name ?? 'Group' }}). To update your communication preferences, contact Group HR.
    </div>
</div>
</body>
</html>
