<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 24px; }
        body { font-family: DejaVu Sans, Arial, sans-serif; color: #0F1F3D; margin: 0; padding: 0; }
        .frame { border: 6px solid {{ $recognition->company?->primary_color ?? '#0F1F3D' }}; padding: 14px; }
        .inner { border: 2px solid {{ $recognition->company?->secondary_color ?? '#B48A3E' }}; padding: 44px 56px; text-align: center; }
        .brand { font-size: 13px; letter-spacing: 3px; font-weight: bold; color: #475569; text-transform: uppercase; }
        .company { font-size: 20px; font-weight: bold; color: {{ $recognition->company?->primary_color ?? '#0F1F3D' }}; margin-top: 6px; }
        .cert-title { font-size: 34px; font-weight: bold; letter-spacing: 2px; margin: 28px 0 8px; color: #0F1F3D; }
        .sub { font-size: 14px; color: #64748B; text-transform: uppercase; letter-spacing: 2px; }
        .recipient { font-size: 30px; font-weight: bold; color: {{ $recognition->company?->primary_color ?? '#1E4E8C' }}; margin: 24px 0 10px; border-bottom: 2px solid #CBD5E1; display: inline-block; padding: 0 36px 8px; }
        .award-name { font-size: 18px; font-weight: bold; margin: 14px 0 8px; }
        .desc { font-size: 13.5px; color: #334155; max-width: 680px; margin: 0 auto 36px; line-height: 1.65; }
        .footer-table { width: 100%; margin-top: 30px; border-collapse: collapse; }
        .footer-table td { width: 33.3%; text-align: center; vertical-align: bottom; font-size: 12px; color: #475569; }
        .sig-line { border-top: 1px solid #94A3B8; width: 75%; margin: 0 auto 6px; }
    </style>
</head>
<body>
<div class="frame">
    <div class="inner">
        <div class="brand">TEAMHUB · ONE TEAM. THREE COMPANIES. ONE HUB.</div>
        <div class="company">{{ strtoupper($recognition->company?->name ?? 'TEAMHUB GROUP') }}</div>

        <div class="cert-title">CERTIFICATE OF RECOGNITION</div>
        <div class="sub">Proudly Presented To</div>

        <div class="recipient">{{ $recognition->person?->full_name }}</div>

        <div class="award-name">{{ $recognition->title }}</div>
        <div class="desc">{{ $recognition->description }}</div>

        <table class="footer-table">
            <tr>
                <td>
                    <div class="sig-line"></div>
                    <strong>{{ $recognition->approver?->name ?? 'Group Management' }}</strong><br>
                    Authorised Approver
                </td>
                <td>
                    <strong>Certificate Ref:</strong><br>
                    {{ $recognition->certificate_code }}
                </td>
                <td>
                    <div class="sig-line"></div>
                    <strong>{{ $recognition->award_date?->format('d F Y') ?? now()->format('d F Y') }}</strong><br>
                    Date Awarded
                </td>
            </tr>
        </table>
    </div>
</div>
</body>
</html>
