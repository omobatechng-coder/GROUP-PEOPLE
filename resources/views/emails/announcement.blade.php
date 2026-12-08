<!DOCTYPE html>
<html>
<body style="font-family:Arial,sans-serif;background:#F4F6F9;padding:24px;color:#0F172A;">
<div style="max-width:620px;margin:0 auto;background:#FFFFFF;border:1px solid #E2E8F0;border-radius:8px;overflow:hidden;">
    <div style="background:{{ $company?->primary_color ?? '#0F1F3D' }};padding:20px 24px;color:#FFFFFF;">
        <div style="font-size:18px;font-weight:700;">{{ $company?->name ?? 'TEAMHUB Group Announcement' }}</div>
        <div style="font-size:11px;opacity:0.85;letter-spacing:1px;">SOL-TAYLOR INVESTMENTS | MEAT CONNOISSEUR | WARE LOG</div>
    </div>
    <div style="padding:24px;">
        <h2 style="margin-top:0;color:#0F1F3D;">{{ $messageModel->subject }}</h2>
        <p>Dear {{ $person->first_name }},</p>
        <div style="line-height:1.65;color:#334155;">{!! $messageModel->body_html !!}</div>

        @if($messageModel->require_acknowledgement)
            <div style="margin-top:24px;padding:16px;background:#EFF6FF;border:1px solid #BFDBFE;border-radius:6px;">
                <strong>Compliance Acknowledgement Required:</strong>
                <p style="margin:6px 0 12px;font-size:13px;">Please confirm that you have received and read this notice.</p>
                <a href="{{ $ackUrl }}" style="display:inline-block;padding:10px 18px;background:#0F1F3D;color:#FFFFFF;text-decoration:none;border-radius:5px;font-weight:700;font-size:13px;">Acknowledge Receipt</a>
            </div>
        @endif
    </div>
    <div style="padding:14px 24px;background:#F8FAFC;border-top:1px solid #E2E8F0;font-size:11.5px;color:#64748B;">
        TEAMHUB — Central Staff Management &amp; Employee Engagement Portal.
    </div>
</div>
</body>
</html>
