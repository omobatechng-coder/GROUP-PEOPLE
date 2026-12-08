<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0F1F3D">
    <meta name="description" content="TEAMHUB — Central Staff Management & Employee Engagement Portal for Sol-Taylor Investments Limited, Meat Connoisseur Nigeria, and WARE LOG CO LTD.">
    <title>@yield('title', 'Overview') — TEAMHUB</title>
    <link rel="manifest" href="/manifest.json">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@500;600;700&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/teamhub.css') }}?v={{ filemtime(public_path('css/teamhub.css')) }}">
    @stack('styles')
</head>
<body>
<div class="th-shell" id="th-shell">
    <div class="th-mobile-overlay" id="th-mobile-overlay"></div>

    <!-- LEFT SIDEBAR: Simplified 5-Item Navigation -->
    <aside class="th-sidebar" id="th-sidebar" aria-label="Main Navigation">
        <div class="th-sidebar-brand">
            <a href="{{ route('dashboard') }}" class="th-brand-lockup">
                <div class="th-brand-mark" aria-hidden="true">
                    <svg width="22" height="22" viewBox="0 0 32 32" fill="none">
                        <circle cx="16" cy="8" r="3.6" fill="#FFFFFF"/>
                        <circle cx="8" cy="22.5" r="3.6" fill="#93C5FD"/>
                        <circle cx="24" cy="22.5" r="3.6" fill="#93C5FD"/>
                        <path d="M16 11.6V17M16 17L10.8 20.4M16 17L21.2 20.4" stroke="#FFFFFF" stroke-width="2.1" stroke-linecap="round"/>
                    </svg>
                </div>
                <div class="th-brand-text">
                    <div class="th-brand-name">TEAMHUB</div>
                    <div class="th-brand-sub">Central Staff Portal</div>
                </div>
            </a>
            <button type="button" class="th-sidebar-toggle" id="th-sidebar-collapse" title="Collapse sidebar" aria-label="Toggle sidebar width">
                <i data-lucide="panel-left-close" style="width:15px;height:15px;"></i>
            </button>
        </div>

        <!-- Persistent Company Context Selector -->
        <div class="th-context-box">
            <label for="th-company-context-select" class="th-context-label">Company Scope</label>
            <form method="POST" action="{{ route('context.company') }}" id="th-context-form">
                @csrf
                <select id="th-company-context-select" name="company_id" class="th-context-select" onchange="this.form.submit()" aria-label="Select active company context">
                    @if($currentUser->isGroupScoped())
                        <option value="all" {{ !$activeCompanyId ? 'selected' : '' }}>All Companies ({{ $accessibleCompanies->count() }})</option>
                    @endif
                    @foreach($accessibleCompanies as $co)
                        <option value="{{ $co->id }}" {{ (int)$activeCompanyId === (int)$co->id ? 'selected' : '' }}>
                            {{ $co->name }}
                        </option>
                    @endforeach
                </select>
            </form>
        </div>

        <!-- 5 Clean Primary Navigation Items -->
        @php
            $isMoreActive = request()->routeIs('more.*', 'celebrations.*', 'companies.*', 'hr.*', 'calendar.*', 'reports.*');
            $isSettingsActive = request()->routeIs('settings.*', 'users.*', 'mfa.*');
        @endphp
        <nav class="th-sidebar-nav">
            <div class="th-nav-group">
                <div class="th-nav-group-title">Workspace</div>

                @if(!$currentUser->isEmployeeOnly())
                    <a href="{{ route('dashboard') }}" class="th-nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                        <i data-lucide="layout-dashboard"></i>
                        <span class="th-nav-label">Overview</span>
                    </a>
                @endif

                @if($currentUser->isEmployeeOnly() && $currentUser->person_id)
                    <a href="{{ route('employees.show', $currentUser->person_id) }}" class="th-nav-link {{ request()->routeIs('employees.*') ? 'active' : '' }}">
                        <i data-lucide="user-circle"></i>
                        <span class="th-nav-label">My Profile</span>
                    </a>
                @else
                    @perm('employees.view')
                        <a href="{{ route('employees.index') }}" class="th-nav-link {{ request()->routeIs('employees.*') ? 'active' : '' }}">
                            <i data-lucide="users"></i>
                            <span class="th-nav-label">Staff</span>
                        </a>
                    @endperm
                @endif

                @perm('communications.view')
                    <a href="{{ route('communications.index') }}" class="th-nav-link {{ request()->routeIs('communications.*') ? 'active' : '' }}">
                        <i data-lucide="message-square"></i>
                        <span class="th-nav-label">Messages</span>
                    </a>
                @endperm

                <a href="{{ route('more.index') }}" class="th-nav-link {{ $isMoreActive ? 'active' : '' }}">
                    <i data-lucide="grid-2x2"></i>
                    <span class="th-nav-label">More</span>
                </a>
            </div>

            <div class="th-nav-group" style="margin-top:auto;padding-top:12px;border-top:1px solid rgba(255,255,255,0.08);">
                <div class="th-nav-group-title">System</div>
                <a href="{{ route('settings.index') }}" class="th-nav-link {{ $isSettingsActive ? 'active' : '' }}">
                    <i data-lucide="settings"></i>
                    <span class="th-nav-label">Settings</span>
                </a>
            </div>
        </nav>

        <!-- Sidebar User Footer -->
        <div class="th-sidebar-footer">
            @if($currentUser->person?->photoUrl())
                <img src="{{ $currentUser->person->photoUrl() }}" alt="{{ $currentUser->name }}" class="th-avatar">
            @else
                <div class="th-avatar">{{ strtoupper(substr($currentUser->name, 0, 2)) }}</div>
            @endif
            <div class="th-sidebar-user-meta" style="min-width:0;flex:1;">
                <div style="font-size:12.5px;font-weight:600;color:#FFF;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $currentUser->name }}</div>
                <div style="font-size:11px;color:#94A3B8;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $currentUser->primaryRoleName() }}</div>
            </div>
        </div>
    </aside>

    <!-- MAIN COLUMN -->
    <div class="th-main-wrap">
        <header class="th-header">
            <div class="th-header-left">
                <button type="button" class="th-mobile-menu-btn" id="th-mobile-menu-btn" aria-label="Open navigation menu">
                    <i data-lucide="menu" style="width:20px;height:20px;"></i>
                </button>
                <div style="min-width:0;">
                    <h1 class="th-page-title">@yield('page_title', 'Overview')</h1>
                    <div class="th-breadcrumbs">
                        <span>TEAMHUB</span>
                        <span>/</span>
                        @yield('breadcrumbs')
                    </div>
                </div>
            </div>

            <div class="th-header-right">
                <div class="th-search-wrap">
                    <i data-lucide="search" class="th-search-icon"></i>
                    <input type="search" id="th-global-search" class="th-search-input" placeholder="Search staff or company..." data-search-url="{{ route('search') }}" autocomplete="off">
                    <div class="th-search-results" id="th-search-results"></div>
                </div>

                @perm('employees.manage')
                    <a href="{{ route('employees.create') }}" class="th-btn th-btn-primary th-btn-sm" style="height:36px;">
                        <i data-lucide="user-plus"></i> Add Staff
                    </a>
                @endperm

                <div class="th-dropdown">
                    <button type="button" class="th-btn th-btn-secondary th-btn-sm" data-dropdown-toggle="th-user-menu" style="height:36px;padding:0 10px;">
                        <span style="max-width:120px;overflow:hidden;text-overflow:ellipsis;">{{ explode(' ', $currentUser->name)[0] }}</span>
                        <i data-lucide="chevron-down" style="width:14px;height:14px;"></i>
                    </button>
                    <div class="th-dropdown-menu" id="th-user-menu">
                        <div style="padding:8px 10px;border-bottom:1px solid var(--border-subtle);margin-bottom:4px;">
                            <div style="font-weight:700;font-size:13px;">{{ $currentUser->name }}</div>
                            <div class="th-text-muted" style="font-size:11.5px;">{{ $currentUser->primaryRoleName() }}</div>
                        </div>
                        @perm('users.manage')
                            <a href="{{ route('users.index') }}" class="th-dropdown-item">
                                <i data-lucide="shield-check" style="width:15px;height:15px;"></i> User Access
                            </a>
                        @endperm
                        <a href="{{ route('mfa.setup') }}" class="th-dropdown-item">
                            <i data-lucide="key-round" style="width:15px;height:15px;"></i> MFA &amp; Security ({{ $currentUser->mfa_enabled ? 'On' : 'Off' }})
                        </a>
                        <a href="{{ route('settings.index') }}" class="th-dropdown-item">
                            <i data-lucide="settings" style="width:15px;height:15px;"></i> Settings &amp; Integrations
                        </a>
                        <form method="POST" action="{{ route('logout') }}" style="margin-top:4px;border-top:1px solid var(--border-subtle);padding-top:4px;">
                            @csrf
                            <button type="submit" class="th-dropdown-item" style="color:#B91C1C;">
                                <i data-lucide="log-out" style="width:15px;height:15px;"></i> Sign Out
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <main class="th-content">
            @if(session('success'))
                <div class="th-alert th-alert-success" role="status">
                    <i data-lucide="check-circle-2" style="width:18px;height:18px;flex-shrink:0;"></i>
                    <div style="flex:1;">{{ session('success') }}</div>
                    @if(session('whatsapp_direct_url'))
                        <a href="{{ session('whatsapp_direct_url') }}" target="_blank" rel="noopener noreferrer" class="th-btn th-btn-success th-btn-sm" style="flex-shrink:0;">
                            <i data-lucide="message-circle"></i> Open WhatsApp{{ session('whatsapp_direct_name') ? ' (' . session('whatsapp_direct_name') . ')' : '' }}
                        </a>
                    @endif
                </div>
            @endif

            @if(session('status'))
                <div class="th-alert th-alert-info" role="status">
                    <i data-lucide="info" style="width:18px;height:18px;flex-shrink:0;"></i>
                    <div>{{ session('status') }}</div>
                </div>
            @endif

            @if($errors->any())
                <div class="th-alert th-alert-danger" role="alert">
                    <i data-lucide="alert-triangle" style="width:18px;height:18px;flex-shrink:0;"></i>
                    <div>
                        <strong>Please review the following:</strong>
                        <ul style="margin:4px 0 0 18px;padding:0;">
                            @foreach($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

            @yield('content')
        </main>

        <footer style="padding:14px 24px;border-top:1px solid var(--border-subtle);background:#FFFFFF;font-size:12px;color:var(--text-muted);display:flex;justify-content:space-between;flex-wrap:wrap;gap:8px;">
            <div>
                <strong style="color:var(--navy-900);">TEAMHUB</strong> · ONE TEAM. THREE COMPANIES. ONE HUB.
            </div>
            <div class="th-cobrand-strip" style="font-size:10.5px;">
                <span>SOL-TAYLOR INVESTMENTS LIMITED</span><span class="th-cobrand-sep">|</span>
                <span>MEAT CONNOISSEUR NIGERIA</span><span class="th-cobrand-sep">|</span>
                <span>WARE LOG CO LTD</span>
            </div>
        </footer>
    </div>
</div>

<script src="{{ asset('vendor/lucide.min.js') }}"></script>
<script src="{{ asset('js/teamhub.js') }}"></script>
@stack('scripts')
</body>
</html>
