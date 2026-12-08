@extends('layouts.app')

@section('title', 'Corporate Greeting Card Studio')
@section('page_title', 'Corporate Birthday Greeting Card Generator')
@section('breadcrumbs')
    <a href="{{ route('celebrations.index') }}">Celebrations</a> <span>/</span> <span>Greeting Card Studio</span>
@endsection

@section('content')
@php
    $defaultCompany = $celebration?->company ?: $companies->first();
    $defaultPerson = $celebration?->person ?: $people->first();
@endphp

<div class="th-grid th-grid-sidebar" style="align-items:start;">
    <!-- Live Canvas Preview -->
    <div class="th-card">
        <div class="th-card-header">
            <div>
                <h2 class="th-card-title">Live Corporate Greeting Card Preview</h2>
                <div class="th-card-subtitle">Refined corporate typography and company branding — exports high-resolution PNG suitable for WhatsApp and Email.</div>
            </div>
            <button type="button" id="btn-download-card" class="th-btn th-btn-primary">
                <i data-lucide="download"></i> Generate &amp; Download PNG
            </button>
        </div>
        <div class="th-card-body" style="background:#EAEFF5;display:flex;justify-content:center;padding:28px;">
            <canvas id="th-card-canvas" width="1080" height="1080" style="width:100%;max-width:540px;height:auto;border-radius:8px;box-shadow:0 16px 36px rgba(15,23,42,0.16);background:#FFFFFF;"></canvas>
        </div>
    </div>

    <!-- Studio Controls -->
    <div class="th-card">
        <div class="th-card-header"><h3 class="th-card-title">Card Configuration</h3></div>
        <div class="th-card-body th-stack">
            <div class="th-field">
                <label class="th-label">Company Branding</label>
                <select id="card-company" class="th-select">
                    @foreach($companies as $co)
                        <option value="{{ $co->id }}"
                            data-name="{{ $co->name }}"
                            data-short="{{ $co->short_name }}"
                            data-primary="{{ $co->primary_color }}"
                            data-secondary="{{ $co->secondary_color }}"
                            data-logo="{{ $co->logoUrl() }}"
                            {{ $defaultCompany?->id === $co->id ? 'selected' : '' }}>
                            {{ $co->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="th-field">
                <label class="th-label">Select Celebrant</label>
                <select id="card-person" class="th-select">
                    @foreach($people as $p)
                        <option value="{{ $p->id }}"
                            data-name="{{ $p->full_name }}"
                            data-role="{{ $p->primaryEmployment?->job_title ?? 'Team Member' }}"
                            data-photo="{{ $p->photoUrl() ?? '' }}"
                            data-initials="{{ $p->initials }}"
                            {{ $defaultPerson?->id === $p->id ? 'selected' : '' }}>
                            {{ $p->full_name }} ({{ $p->primaryEmployment?->company?->short_name ?? 'Staff' }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="th-field">
                <label class="th-label">Corporate Card Template</label>
                <select id="card-template" class="th-select">
                    <option value="executive_classic" {{ ($celebration?->template_key ?? '') === 'executive_classic' ? 'selected' : '' }}>Executive Classic (Ivory &amp; Brand Crest)</option>
                    <option value="navy_crest" {{ ($celebration?->template_key ?? '') === 'navy_crest' ? 'selected' : '' }}>Executive Navy Prestige</option>
                    <option value="modern_editorial" {{ ($celebration?->template_key ?? '') === 'modern_editorial' ? 'selected' : '' }}>Modern Split Editorial</option>
                    <option value="minimal_gold" {{ ($celebration?->template_key ?? '') === 'minimal_gold' ? 'selected' : '' }}>Minimalist Boardroom Gold</option>
                </select>
            </div>

            <div class="th-field">
                <label class="th-label">Occasion Eyebrow</label>
                <input type="text" id="card-eyebrow" class="th-input" value="{{ $celebration && $celebration->type !== 'birthday' ? strtoupper(str_replace('_', ' ', $celebration->type)) : 'WARM BIRTHDAY WISHES' }}">
            </div>

            <div class="th-field">
                <label class="th-label">Employee Display Name</label>
                <input type="text" id="card-name" class="th-input" value="{{ $defaultPerson?->full_name ?? 'Valued Colleague' }}">
            </div>

            <div class="th-field">
                <label class="th-label">Role / Department Subtitle</label>
                <input type="text" id="card-role" class="th-input" value="{{ $defaultPerson?->primaryEmployment?->job_title ?? 'Valued Team Member' }}">
            </div>

            <div class="th-field">
                <label class="th-label">Greeting Message</label>
                <textarea id="card-message" class="th-textarea" rows="4">{{ $celebration?->message_body ?? 'On behalf of Management and your colleagues, we wish you a wonderful birthday filled with good health, joy, and continued excellence.' }}</textarea>
            </div>

            <div class="th-field">
                <label class="th-label">Management Sign-Off</label>
                <input type="text" id="card-signoff" class="th-input" value="{{ $celebration?->card_config['sign_off'] ?? ('Management, ' . ($defaultCompany?->name ?? 'TEAMHUB')) }}">
            </div>

            <div class="th-field">
                <label class="th-label">Upload Custom Photo Override (Optional)</label>
                <input type="file" id="card-photo-upload" class="th-input" accept="image/*">
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const canvas = document.getElementById('th-card-canvas');
const ctx = canvas.getContext('2d');
let customPhotoUrl = null;

function loadImage(src) {
    return new Promise((resolve) => {
        if (!src) return resolve(null);
        const img = new Image();
        img.crossOrigin = 'anonymous';
        img.onload = () => resolve(img);
        img.onerror = () => resolve(null);
        img.src = src;
    });
}

function wrapText(ctx, text, x, y, maxWidth, lineHeight, align = 'center') {
    ctx.textAlign = align;
    const paragraphs = String(text || '').replace(/\r/g, '').split('\n');
    let cy = y;
    for (const para of paragraphs) {
        if (!para.trim()) { cy += lineHeight * 0.5; continue; }
        const words = para.split(/\s+/);
        let line = '';
        for (const w of words) {
            const test = line ? line + ' ' + w : w;
            if (ctx.measureText(test).width > maxWidth && line) {
                ctx.fillText(line, x, cy);
                line = w;
                cy += lineHeight;
            } else {
                line = test;
            }
        }
        if (line) { ctx.fillText(line, x, cy); cy += lineHeight; }
    }
    return cy;
}

async function renderCard() {
    const coOpt = document.getElementById('card-company').selectedOptions[0];
    const pOpt = document.getElementById('card-person').selectedOptions[0];
    const tpl = document.getElementById('card-template').value;

    const primary = coOpt.dataset.primary || '#1B365D';
    const secondary = coOpt.dataset.secondary || '#B48A3E';
    const coName = coOpt.dataset.name || 'TEAMHUB';
    const logoImg = await loadImage(coOpt.dataset.logo);
    const photoImg = await loadImage(customPhotoUrl || pOpt.dataset.photo);

    const eyebrow = document.getElementById('card-eyebrow').value;
    const empName = document.getElementById('card-name').value;
    const empRole = document.getElementById('card-role').value;
    const msg = document.getElementById('card-message').value;
    const signOff = document.getElementById('card-signoff').value;

    const W = 1080, H = 1080;
    ctx.clearRect(0, 0, W, H);

    const isDark = tpl === 'navy_crest';
    const isSplit = tpl === 'modern_editorial';

    // Background
    if (isDark) {
        ctx.fillStyle = '#0F1F3D';
        ctx.fillRect(0, 0, W, H);
        // Subtle architectural border
        ctx.strokeStyle = secondary;
        ctx.lineWidth = 4;
        ctx.strokeRect(42, 42, W - 84, H - 84);
        ctx.strokeStyle = 'rgba(255,255,255,0.16)';
        ctx.lineWidth = 1.5;
        ctx.strokeRect(56, 56, W - 112, H - 112);
    } else if (isSplit) {
        ctx.fillStyle = '#FFFFFF';
        ctx.fillRect(0, 0, W, H);
        ctx.fillStyle = primary;
        ctx.fillRect(0, 0, W, 320);
        ctx.fillStyle = secondary;
        ctx.fillRect(0, 320, W, 8);
    } else if (tpl === 'minimal_gold') {
        ctx.fillStyle = '#FAF8F4';
        ctx.fillRect(0, 0, W, H);
        ctx.strokeStyle = '#C6A15B';
        ctx.lineWidth = 5;
        ctx.strokeRect(44, 44, W - 88, H - 88);
    } else {
        // Executive Classic
        ctx.fillStyle = '#FFFFFF';
        ctx.fillRect(0, 0, W, H);
        ctx.fillStyle = primary;
        ctx.fillRect(0, 0, W, 20);
        ctx.fillRect(0, H - 20, W, 20);
        ctx.strokeStyle = '#E2E8F0';
        ctx.lineWidth = 2;
        ctx.strokeRect(48, 48, W - 96, H - 96);
    }

    // Company Logo & Name Header
    if (logoImg) {
        ctx.drawImage(logoImg, 84, 82, 74, 74);
    }
    ctx.textAlign = 'left';
    ctx.fillStyle = (isDark || isSplit) ? '#FFFFFF' : '#0F1F3D';
    ctx.font = '700 24px Inter, sans-serif';
    ctx.fillText(coName.toUpperCase(), 178, 114);
    ctx.fillStyle = (isDark || isSplit) ? 'rgba(255,255,255,0.72)' : '#64748B';
    ctx.font = '600 15px Inter, sans-serif';
    ctx.fillText('TEAMHUB · ONE TEAM. THREE COMPANIES. ONE HUB.', 178, 142);

    // Circular Employee Portrait
    const cx = W / 2, cy = isSplit ? 320 : 345, rad = 136;
    ctx.save();
    ctx.beginPath();
    ctx.arc(cx, cy, rad + 8, 0, Math.PI * 2);
    ctx.fillStyle = isDark ? secondary : '#FFFFFF';
    ctx.fill();
    ctx.lineWidth = 4;
    ctx.strokeStyle = isDark ? secondary : primary;
    ctx.stroke();

    ctx.beginPath();
    ctx.arc(cx, cy, rad, 0, Math.PI * 2);
    ctx.clip();
    if (photoImg) {
        const ratio = Math.max((rad * 2) / photoImg.width, (rad * 2) / photoImg.height);
        const dw = photoImg.width * ratio;
        const dh = photoImg.height * ratio;
        ctx.drawImage(photoImg, cx - dw / 2, cy - dh / 2, dw, dh);
    } else {
        ctx.fillStyle = primary;
        ctx.fillRect(cx - rad, cy - rad, rad * 2, rad * 2);
        ctx.fillStyle = '#FFFFFF';
        ctx.textAlign = 'center';
        ctx.font = '700 72px Inter, sans-serif';
        ctx.fillText(pOpt.dataset.initials || 'TH', cx, cy + 25);
    }
    ctx.restore();

    // Eyebrow
    ctx.textAlign = 'center';
    ctx.fillStyle = isDark ? '#93C5FD' : secondary;
    ctx.font = '700 19px Inter, sans-serif';
    ctx.fillText(eyebrow.toUpperCase(), cx, cy + rad + 58);

    // Employee Name
    ctx.fillStyle = isDark ? '#FFFFFF' : '#0F1F3D';
    ctx.font = '700 46px "DM Sans", Inter, sans-serif';
    ctx.fillText(empName, cx, cy + rad + 114);

    // Role subtitle
    ctx.fillStyle = isDark ? '#CBD5E1' : '#475569';
    ctx.font = '500 22px Inter, sans-serif';
    ctx.fillText(empRole, cx, cy + rad + 150);

    // Divider line
    ctx.fillStyle = isDark ? secondary : primary;
    ctx.fillRect(cx - 48, cy + rad + 174, 96, 4);

    // Message body
    ctx.fillStyle = isDark ? '#E2E8F0' : '#334155';
    ctx.font = '400 23px Inter, sans-serif';
    wrapText(ctx, msg, cx, cy + rad + 224, 820, 35, 'center');

    // Sign-off footer
    ctx.fillStyle = isDark ? '#93C5FD' : primary;
    ctx.font = '700 21px Inter, sans-serif';
    ctx.fillText(signOff, cx, H - 88);
}

document.getElementById('card-person').addEventListener('change', (e) => {
    const opt = e.target.selectedOptions[0];
    document.getElementById('card-name').value = opt.dataset.name || '';
    document.getElementById('card-role').value = opt.dataset.role || '';
    customPhotoUrl = null;
    renderCard();
});

document.getElementById('card-company').addEventListener('change', (e) => {
    const opt = e.target.selectedOptions[0];
    document.getElementById('card-signoff').value = 'Management, ' + (opt.dataset.name || 'TEAMHUB');
    renderCard();
});

document.getElementById('card-photo-upload').addEventListener('change', (e) => {
    const f = e.target.files[0];
    if (!f) return;
    customPhotoUrl = URL.createObjectURL(f);
    renderCard();
});

['card-template', 'card-eyebrow', 'card-name', 'card-role', 'card-message', 'card-signoff'].forEach((id) => {
    document.getElementById(id).addEventListener('input', renderCard);
});

document.getElementById('btn-download-card').addEventListener('click', () => {
    const link = document.createElement('a');
    const slug = (document.getElementById('card-name').value || 'celebration').toLowerCase().replace(/[^a-z0-9]+/g, '_');
    link.download = `TEAMHUB_Greeting_${slug}.png`;
    link.href = canvas.toDataURL('image/png');
    link.click();
});

document.addEventListener('DOMContentLoaded', renderCard);
</script>
@endpush
