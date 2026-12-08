@extends('layouts.guest')

@section('title', 'Sign In')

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
                <h1 style="font-size:27px;line-height:1.25;color:#FFFFFF;font-weight:700;margin-bottom:14px;">
                    One central staff management portal across three companies.
                </h1>
                <p style="color:#CBD5E1;font-size:14.5px;line-height:1.65;margin:0;">
                    Restricted to authorised administrators and invited users. Manage genuine employee records, multi-company assignments, and WhatsApp &amp; SMS communications securely.
                </p>
            </div>
        </div>

        <div style="margin-top:36px;padding-top:20px;border-top:1px solid rgba(255,255,255,0.1);display:flex;justify-content:space-between;flex-wrap:wrap;gap:10px;font-size:12px;color:#94A3B8;">
            <span style="font-weight:700;letter-spacing:0.09em;color:#E2E8F0;">ONE TEAM. THREE COMPANIES. ONE HUB.</span>
            <span>Authorised Access Only</span>
        </div>
    </section>

    <section class="th-auth-form-pane">
        <div class="th-auth-card">
            <div style="margin-bottom:24px;">
                <h2 style="font-size:21px;font-weight:700;">Sign in to TEAMHUB</h2>
                <p class="th-text-muted" style="margin:4px 0 0;">Enter your administrator or invited portal credentials.</p>
            </div>

            @if(session('status'))
                <div class="th-alert th-alert-info">{{ session('status') }}</div>
            @endif

            @if($errors->any())
                <div class="th-alert th-alert-danger">
                    <div>{{ $errors->first() }}</div>
                </div>
            @endif

            <form method="POST" action="{{ route('login.submit') }}" class="th-stack" id="th-login-form">
                @csrf
                <div class="th-field">
                    <label for="email" class="th-label">Email Address</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" class="th-input" placeholder="you@company.com" required autofocus autocomplete="username">
                </div>

                <div class="th-field">
                    <div class="th-between">
                        <label for="password" class="th-label">Password</label>
                        <a href="{{ route('password.request') }}" style="font-size:12px;font-weight:600;">Forgot password?</a>
                    </div>
                    <input type="password" id="password" name="password" class="th-input" placeholder="Enter your password" required autocomplete="current-password">
                </div>

                <label style="display:flex;align-items:center;gap:8px;font-size:13px;color:var(--text-secondary);cursor:pointer;">
                    <input type="checkbox" name="remember" value="1" {{ old('remember') ? 'checked' : '' }}>
                    Keep me signed in on this device
                </label>

                <button type="submit" class="th-btn th-btn-navy" style="width:100%;height:42px;font-size:14px;">
                    <i data-lucide="lock"></i>
                    Sign In
                </button>
            </form>

            <div style="margin-top:20px;padding-top:16px;border-top:1px solid var(--border-subtle);font-size:12px;color:var(--text-muted);display:flex;gap:8px;align-items:flex-start;">
                <i data-lucide="shield-check" style="width:16px;height:16px;color:var(--brand-blue);flex-shrink:0;margin-top:1px;"></i>
                <span>Private portal. Public registration is disabled; additional accounts are created only by the Group Administrator.</span>
            </div>
        </div>
    </section>
</div>
@endsection
