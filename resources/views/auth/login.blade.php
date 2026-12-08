@extends('layouts.guest')

@section('title', 'Sign In')

@section('content')
<div class="th-auth-shell">
    <!-- Left Corporate Identity Pane -->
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

            <!-- Equal Side-by-Side Co-Branding Strip -->
            <div style="margin-top:34px;padding:16px;border-radius:8px;background:rgba(255,255,255,0.05);border:1px solid rgba(255,255,255,0.1);">
                <div style="font-size:10px;letter-spacing:0.12em;text-transform:uppercase;color:#94A3B8;margin-bottom:10px;font-weight:600;">Participating Group Companies</div>
                <div style="display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;align-items:center;font-size:11px;font-weight:700;letter-spacing:0.04em;color:#F8FAFC;">
                    <span style="display:flex;align-items:center;gap:7px;padding-right:8px;border-right:1px solid rgba(255,255,255,0.18);">
                        <img src="{{ asset('images/companies/sol-taylor.svg') }}" alt="Sol-Taylor Investments" style="width:22px;height:22px;border-radius:5px;flex-shrink:0;">
                        <span>SOL-TAYLOR INVESTMENTS</span>
                    </span>
                    <span style="display:flex;align-items:center;gap:7px;padding-right:8px;border-right:1px solid rgba(255,255,255,0.18);">
                        <img src="{{ asset('images/companies/meat-connoisseur.svg') }}" alt="Meat Connoisseur Nigeria" style="width:22px;height:22px;border-radius:5px;flex-shrink:0;">
                        <span>MEAT CONNOISSEUR</span>
                    </span>
                    <span style="display:flex;align-items:center;gap:7px;">
                        <img src="{{ asset('images/companies/ware-log.svg') }}" alt="WARE LOG CO LTD" style="width:22px;height:22px;border-radius:5px;flex-shrink:0;">
                        <span>WARE LOG</span>
                    </span>
                </div>
            </div>

            <div style="margin-top:36px;max-width:460px;">
                <h1 style="font-size:28px;line-height:1.25;color:#FFFFFF;font-weight:700;margin-bottom:14px;">
                    One platform. Three companies. Unified human resources governance.
                </h1>
                <p style="color:#CBD5E1;font-size:14.5px;line-height:1.65;margin:0;">
                    Centralised staff records, multi-company employment assignments, management-approved celebrations, compliance acknowledgements, and NDPA-aligned data governance.
                </p>
            </div>
        </div>

        <div style="margin-top:36px;padding-top:20px;border-top:1px solid rgba(255,255,255,0.1);display:flex;justify-content:space-between;flex-wrap:wrap;gap:10px;font-size:12px;color:#94A3B8;">
            <span style="font-weight:700;letter-spacing:0.09em;color:#E2E8F0;">ONE TEAM. THREE COMPANIES. ONE HUB.</span>
            <span>NDPA &amp; Nigeria Labour Act Compliant</span>
        </div>
    </section>

    <!-- Right Sign-In Form Pane -->
    <section class="th-auth-form-pane">
        <div class="th-auth-card">
            <div style="margin-bottom:24px;">
                <h2 style="font-size:21px;font-weight:700;">Welcome back</h2>
                <p class="th-text-muted" style="margin:4px 0 0;">Sign in to access your authorised TEAMHUB workspace.</p>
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
                    <label for="email" class="th-label">Work Email Address</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" class="th-input" placeholder="name@teamhub.ng" required autofocus autocomplete="username">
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
                    Keep me signed in on this trusted device
                </label>

                <button type="submit" class="th-btn th-btn-navy" style="width:100%;height:42px;font-size:14px;">
                    <i data-lucide="lock"></i>
                    Sign In to TEAMHUB
                </button>
            </form>

            <div style="margin-top:20px;padding-top:16px;border-top:1px solid var(--border-subtle);font-size:12px;color:var(--text-muted);display:flex;gap:8px;align-items:flex-start;">
                <i data-lucide="shield-check" style="width:16px;height:16px;color:var(--brand-blue);flex-shrink:0;margin-top:1px;"></i>
                <span>Protected by encrypted sessions, login rate-limiting, TOTP MFA, and server-side company isolation. All sign-in activity is audited.</span>
            </div>

            @if(config('teamhub.demo_mode'))
                <details style="margin-top:18px;padding:12px;background:var(--bg-subtle);border:1px solid var(--border-subtle);border-radius:8px;">
                    <summary style="font-size:12px;font-weight:700;color:var(--navy-900);cursor:pointer;">
                        Demo Preview Accounts (Click to Autofill)
                    </summary>
                    <div style="margin-top:10px;display:flex;flex-direction:column;gap:6px;font-size:12px;">
                        @php
                            $demos = [
                                ['Group Super Admin', 'superadmin@teamhub.ng', 'All 3 Companies'],
                                ['Group HR Admin', 'hr.group@teamhub.ng', 'All 3 Companies'],
                                ['Company Admin (STI)', 'admin.soltaylor@teamhub.ng', 'Sol-Taylor Only'],
                                ['Company HR (MCN)', 'hr.meatconnoisseur@teamhub.ng', 'Meat Connoisseur Only'],
                                ['Dept Manager (WLG)', 'manager.warelog@teamhub.ng', 'Warehouse Dept Only'],
                                ['Employee Self-Service', 'employee@teamhub.ng', 'Own Profile Only'],
                                ['Group Auditor', 'auditor@teamhub.ng', 'Read-Only + Audit'],
                            ];
                        @endphp
                        @foreach($demos as [$label, $mail, $scope])
                            <button type="button" onclick="document.getElementById('email').value='{{ $mail }}';document.getElementById('password').value='TeamHub@2026';"
                                style="display:flex;justify-content:space-between;align-items:center;padding:6px 8px;border:1px solid var(--border-subtle);border-radius:6px;background:#FFF;cursor:pointer;font-size:11.5px;text-align:left;">
                                <span><strong>{{ $label }}</strong><br><span class="th-text-muted">{{ $mail }}</span></span>
                                <span class="th-badge th-badge-info" style="font-size:10px;">{{ $scope }}</span>
                            </button>
                        @endforeach
                        <div class="th-text-muted" style="font-size:11px;margin-top:4px;">Demo password: <code>TeamHub@2026</code></div>
                    </div>
                </details>
            @endif
        </div>
    </section>
</div>
@endsection
