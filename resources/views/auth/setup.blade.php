@extends('layouts.guest')

@section('title', 'First-Time Owner Setup')

@section('content')
<div class="th-auth-shell">
    <section class="th-auth-brand-pane">
        <div>
            <div style="display:flex;align-items:center;gap:14px;">
                <div style="width:46px;height:46px;border-radius:10px;background:#1E4E8C;display:flex;align-items:center;justify-content:center;border:1px solid rgba(255,255,255,0.18);">
                    <svg width="28" height="28" viewBox="0 0 32 32" fill="none">
                        <circle cx="16" cy="8" r="3.6" fill="#FFFFFF"/>
                        <circle cx="8" cy="22.5" r="3.6" fill="#93C5FD"/>
                        <circle cx="24" cy="22.5" r="3.6" fill="#93C5FD"/>
                        <path d="M16 11.6V17M16 17L10.8 20.4M16 17L21.2 20.4" stroke="#FFFFFF" stroke-width="2.2" stroke-linecap="round"/>
                    </svg>
                </div>
                <div>
                    <div style="font-family:var(--font-display);font-size:24px;font-weight:800;letter-spacing:0.12em;color:#FFFFFF;">TEAMHUB</div>
                    <div style="font-size:11px;letter-spacing:0.14em;text-transform:uppercase;color:#93C5FD;font-weight:600;">CENTRAL STAFF MANAGEMENT PORTAL</div>
                </div>
            </div>

            <div style="margin-top:34px;padding:16px;border-radius:8px;background:rgba(255,255,255,0.05);border:1px solid rgba(255,255,255,0.1);">
                <div style="font-size:10px;letter-spacing:0.12em;text-transform:uppercase;color:#94A3B8;margin-bottom:10px;font-weight:600;">Participating Group Companies</div>
                <div style="display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;align-items:center;font-size:10.5px;font-weight:700;letter-spacing:0.04em;color:#F8FAFC;">
                    <span style="display:flex;align-items:center;gap:7px;padding-right:8px;border-right:1px solid rgba(255,255,255,0.18);">
                        <img src="{{ asset('images/companies/sol-taylor.svg') }}" alt="Sol-Taylor Investments Limited" style="width:22px;height:22px;border-radius:5px;flex-shrink:0;">
                        <span>SOL-TAYLOR INVESTMENTS LIMITED</span>
                    </span>
                    <span style="display:flex;align-items:center;gap:7px;padding-right:8px;border-right:1px solid rgba(255,255,255,0.18);">
                        <img src="{{ asset('images/companies/meat-connoisseur.svg') }}" alt="Meat Connoisseur Nigeria" style="width:22px;height:22px;border-radius:5px;flex-shrink:0;">
                        <span>MEAT CONNOISSEUR NIGERIA</span>
                    </span>
                    <span style="display:flex;align-items:center;gap:7px;">
                        <img src="{{ asset('images/companies/ware-log.svg') }}" alt="WARE LOG CO LTD" style="width:22px;height:22px;border-radius:5px;flex-shrink:0;">
                        <span>WARE LOG CO LTD</span>
                    </span>
                </div>
            </div>

            <div style="margin-top:36px;max-width:460px;">
                <h1 style="font-size:26px;line-height:1.25;color:#FFFFFF;font-weight:700;margin-bottom:14px;">
                    Initial Owner Account Setup
                </h1>
                <p style="color:#CBD5E1;font-size:14px;line-height:1.65;margin:0;">
                    No administrator account exists yet. Create your sole Group Super Administrator account below. Once completed, this setup page is <strong>permanently closed</strong> and only your account can access TEAMHUB until you manually invite additional users.
                </p>
            </div>
        </div>

        <div style="margin-top:36px;padding-top:20px;border-top:1px solid rgba(255,255,255,0.1);font-size:12px;color:#94A3B8;">
            <strong style="color:#E2E8F0;letter-spacing:0.08em;">ONE TEAM. THREE COMPANIES. ONE HUB.</strong>
        </div>
    </section>

    <section class="th-auth-form-pane">
        <div class="th-auth-card">
            <div style="margin-bottom:20px;">
                <span class="th-badge th-badge-info" style="margin-bottom:8px;">One-Time Protected Setup</span>
                <h2 style="font-size:21px;font-weight:700;">Create Owner Account</h2>
                <p class="th-text-muted" style="margin:4px 0 0;">This account receives full group-level administrative authority.</p>
            </div>

            @if($errors->any())
                <div class="th-alert th-alert-danger">
                    <ul style="margin:0;padding-left:18px;">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('setup.store') }}" class="th-stack">
                @csrf
                @if($requiresSecret)
                    <div class="th-field">
                        <label for="setup_secret" class="th-label">One-Time Setup Secret *</label>
                        <input type="password" id="setup_secret" name="setup_secret" class="th-input" required autofocus placeholder="Enter TEAMHUB_SETUP_SECRET">
                        <div class="th-help">Found in your server / Render Dashboard → Environment → <code>TEAMHUB_SETUP_SECRET</code>.</div>
                    </div>
                @endif

                <div class="th-field">
                    <label for="name" class="th-label">Your Full Name *</label>
                    <input type="text" id="name" name="name" value="{{ old('name') }}" class="th-input" required {{ !$requiresSecret ? 'autofocus' : '' }} placeholder="e.g. Managing Director Name">
                </div>

                <div class="th-field">
                    <label for="email" class="th-label">Your Email Address *</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" class="th-input" required placeholder="owner@company.com">
                </div>

                <div class="th-field">
                    <label for="password" class="th-label">Password (minimum 12 characters) *</label>
                    <input type="password" id="password" name="password" class="th-input" required minlength="12" autocomplete="new-password">
                </div>

                <div class="th-field">
                    <label for="password_confirmation" class="th-label">Confirm Password *</label>
                    <input type="password" id="password_confirmation" name="password_confirmation" class="th-input" required minlength="12" autocomplete="new-password">
                </div>

                <button type="submit" class="th-btn th-btn-navy" style="width:100%;height:42px;font-size:14px;">
                    <i data-lucide="shield-check"></i>
                    Create Owner Account &amp; Lock Setup
                </button>
            </form>
        </div>
    </section>
</div>
@endsection
