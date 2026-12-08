<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0F1F3D">
    <meta name="description" content="TEAMHUB — Central Staff Management & Employee Engagement Portal for Sol-Taylor Investments Limited, Meat Connoisseur Nigeria, and WARE LOG CO LTD.">
    <title>@yield('title', 'Dashboard') — TEAMHUB</title>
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

    <!-- LEFT SIDEBAR -->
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
            <label for="th-company-context-select" class="th-context-label">Company Context</label>
            <form method="POST" action="{{ route('context.company') }}" id="th-context-form">
                @csrf
                <select id="th-company-context-select" name="company_id" class="th-context-select" onchange="this.form.submit()" aria-label="Select active company context">
                    @if($currentUser->isGroupScoped())
                        <option value="all" {{ !$activeCompanyId ? 'selected' : '' }}>All Group Companies ({{ $accessibleCompanies->count() }})</option>
                    @endif
                    @foreach($accessibleCompanies as $co)
                        <option value="{{ $co->id }}" {{ (int)$activeCompanyId === (int)$co->id ? 'selected' : '' }}>
                            {{ $co->name }}
                        </option>
                    @endforeach
                </select>
            </form>
        </div>

        <!-- Navigation Links -->
        <nav class="th-sidebar-nav">
            <div class="th-nav-group">
                <div class="th-nav-group-title">Group Overview</div>
                @if(!$currentUser->isEmployeeOnly())
                    <a href="{{ route('dashboard') }}" class="th-nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                        <i data-lucide="layout-dashboard"></i>
                        <span class="th-nav-label">Dashboard</span>
                    </a>
                @endif
                @perm('companies.view')
                    <a href="{{ route('companies.index') }}" class="th-nav-link {{ request()->routeIs('companies.*') ? 'active' : '' }}">
                        <i data-lucide="building-2"></i>
                        <span class="th-nav-label">Companies</span>
                    </a>
                @endperm
                @if($currentUser->isEmployeeOnly() && $currentUser->person_id)
                    <a href="{{ route('employees.show', $currentUser->person_id) }}" class="th-nav-link {{ request()->routeIs('employees.show') ? 'active' : '' }}">
                        <i data-lucide="user-circle"></i>
                        <span class="th-nav-label">My Profile</span>
                    </a>
                @else
                    @perm('employees.view')
                        <a href="{{ route('employees.index') }}" class="th-nav-link {{ request()->routeIs('employees.*') ? 'active' : '' }}">
                            <i data-lucide="users"></i>
                            <span class="th-nav-label">Staff Directory</span>
                        </a>
                    @endperm
                @endif
            </div>

            <div class="th-nav-group">
                <div class="th-nav-group-title">Engagement &amp; Comms</div>
                @perm('celebrations.view')
                    <a href="{{ route('celebrations.index') }}" class="th-nav-link {{ request()->routeIs('celebrations.index') ? 'active' : '' }}">
                        <i data-lucide="cake"></i>
                        <span class="th-nav-label">Birthday Centre</span>
                    </a>
                    <a href="{{ route('celebrations.approvals') }}" class="th-nav-link {{ request()->routeIs('celebrations.approvals') ? 'active' : '' }}">
                        <i data-lucide="badge-check"></i>
                        <span class="th-nav-label">Birthday Approvals</span>
                    </a>
                    <a href="{{ route('celebrations.card-studio') }}" class="th-nav-link {{ request()->routeIs('celebrations.card-studio') ? 'active' : '' }}">
                        <i data-lucide="palette"></i>
                        <span class="th-nav-label">Greeting Card Studio</span>
                    </a>
                @endperm
                @perm('communications.view')
                    <a href="{{ route('communications.index') }}" class="th-nav-link {{ request()->routeIs('communications.index', 'communications.create') ? 'active' : '' }}">
                        <i data-lucide="megaphone"></i>
                        <span class="th-nav-label">Communications</span>
                    </a>
                    <a href="{{ route('communications.acknowledgements') }}" class="th-nav-link {{ request()->routeIs('communications.acknowledgements') ? 'active' : '' }}">
                        <i data-lucide="clipboard-check"></i>
                        <span class="th-nav-label">Acknowledgements</span>
                    </a>
                @endperm
                @perm('calendar.view')
                    <a href="{{ route('calendar.index') }}" class="th-nav-link {{ request()->routeIs('calendar.*') ? 'active' : '' }}">
                        <i data-lucide="calendar-days"></i>
                        <span class="th-nav-label">Group Calendar</span>
                    </a>
                @endperm
            </div>

            <div class="th-nav-group">
                <div class="th-nav-group-title">HR Management</div>
                @perm('hr.onboarding')
                    <a href="{{ route('hr.onboarding') }}" class="th-nav-link {{ request()->routeIs('hr.onboarding*') ? 'active' : '' }}">
                        <i data-lucide="user-plus"></i>
                        <span class="th-nav-label">Onboarding</span>
                    </a>
                @endperm
                @perm('hr.documents')
                    <a href="{{ route('hr.documents') }}" class="th-nav-link {{ request()->routeIs('hr.documents*') ? 'active' : '' }}">
                        <i data-lucide="folder-lock"></i>
                        <span class="th-nav-label">Staff Documents</span>
                    </a>
                @endperm
                @perm('hr.leave')
                    <a href="{{ route('hr.leave') }}" class="th-nav-link {{ request()->routeIs('hr.leave*') ? 'active' : '' }}">
                        <i data-lucide="calendar-clock"></i>
                        <span class="th-nav-label">Leave Management</span>
                    </a>
                @endperm
                @perm('hr.training')
                    <a href="{{ route('hr.training') }}" class="th-nav-link {{ request()->routeIs('hr.training*') ? 'active' : '' }}">
                        <i data-lucide="graduation-cap"></i>
                        <span class="th-nav-label">Training &amp; Certs</span>
                    </a>
                @endperm
                @perm('hr.performance')
                    <a href="{{ route('hr.performance') }}" class="th-nav-link {{ request()->routeIs('hr.performance*') ? 'active' : '' }}">
                        <i data-lucide="target"></i>
                        <span class="th-nav-label">Performance</span>
                    </a>
                @endperm
                @perm('hr.recognition')
                    <a href="{{ route('hr.recognition') }}" class="th-nav-link {{ request()->routeIs('hr.recognition*') ? 'active' : '' }}">
                        <i data-lucide="award"></i>
                        <span class="th-nav-label">Recognition</span>
                    </a>
                @endperm
                @perm('hr.feedback')
                    <a href="{{ route('hr.feedback') }}" class="th-nav-link {{ request()->routeIs('hr.feedback*') ? 'active' : '' }}">
                        <i data-lucide="message-square-heart"></i>
                        <span class="th-nav-label">Employee Feedback</span>
                    </a>
                @endperm
                @perm('hr.offboarding')
                    <a href="{{ route('hr.offboarding') }}" class="th-nav-link {{ request()->routeIs('hr.offboarding*') ? 'active' : '' }}">
                        <i data-lucide="user-minus"></i>
                        <span class="th-nav-label">Offboarding</span>
                    </a>
                @endperm
            </div>

            <div class="th-nav-group">
                <div class="th-nav-group-title">Administration</div>
                @perm('reports.view')
                    <a href="{{ route('reports.index') }}" class="th-nav-link {{ request()->routeIs('reports.*') ? 'active' : '' }}">
                        <i data-lucide="bar-chart-3"></i>
                        <span class="th-nav-label">Reports &amp; Analytics</span>
                    </a>
                @endperm
                @perm('users.manage')
                    <a href="{{ route('users.index') }}" class="th-nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}">
                        <i data-lucide="shield-check"></i>
                        <span class="th-nav-label">Users &amp; Access</span>
                    </a>
                @endperm
                <a href="{{ route('settings.index') }}" class="th-nav-link {{ request()->routeIs('settings.*', 'mfa.setup') ? 'active' : '' }}">
                    <i data-lucide="settings"></i>
                    <span class="th-nav-label">Settings &amp; NDPA</span>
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
        <!-- TOP HEADER -->
        <header class="th-header">
            <div class="th-header-left">
                <button type="button" class="th-mobile-menu-btn" id="th-mobile-menu-btn" aria-label="Open navigation menu">
                    <i data-lucide="menu" style="width:20px;height:20px;"></i>
                </button>
                <div style="min-width:0;">
                    <h1 class="th-page-title">@yield('page_title', 'Group Overview')</h1>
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
                    <input type="search" id="th-global-search" class="th-search-input" placeholder="Search staff, ID, company..." data-search-url="{{ route('search') }}" autocomplete="off">
                    <div class="th-search-results" id="th-search-results"></div>
                </div>

                @perm('celebrations.view')
                <a href="{{ route('celebrations.approvals') }}" class="th-icon-btn" title="Pending Approvals & Notifications" aria-label="Pending Approvals">
                    <i data-lucide="bell" style="width:17px;height:17px;"></i>
                </a>
                @endperm

                <a href="{{ route('settings.index', ['tab' => 'compliance']) }}" class="th-icon-btn" title="NDPA Privacy & Help" aria-label="NDPA Privacy & Compliance">
                    <i data-lucide="help-circle" style="width:17px;height:17px;"></i>
                </a>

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
                        @if($currentUser->person_id)
                            <a href="{{ route('employees.show', $currentUser->person_id) }}" class="th-dropdown-item">
                                <i data-lucide="user" style="width:15px;height:15px;"></i> My Employee Profile
                            </a>
                        @endif
                        <a href="{{ route('mfa.setup') }}" class="th-dropdown-item">
                            <i data-lucide="key-round" style="width:15px;height:15px;"></i> MFA &amp; Security ({{ $currentUser->mfa_enabled ? 'On' : 'Off' }})
                        </a>
                        <a href="{{ route('settings.index') }}" class="th-dropdown-item">
                            <i data-lucide="settings" style="width:15px;height:15px;"></i> System Settings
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

        @if(config('teamhub.demo_mode'))
            <div class="th-demo-banner">
                <div>
                    <strong>DEMO ENVIRONMENT</strong> — Sample data seeded for <strong>SOL-TAYLOR INVESTMENTS</strong> | <strong>MEAT CONNOISSEUR</strong> | <strong>WARE LOG</strong>. External WhatsApp &amp; SMTP delivery requires verified production credentials.
                </div>
                <span class="th-badge th-badge-warning">WAT · Africa/Lagos</span>
            </div>
        @endif

        <main class="th-content">
            @if(session('success'))
                <div class="th-alert th-alert-success" role="status">
                    <i data-lucide="check-circle-2" style="width:18px;height:18px;flex-shrink:0;"></i>
                    <div>{{ session('success') }}</div>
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
                <span>SOL-TAYLOR INVESTMENTS</span><span class="th-cobrand-sep">|</span>
                <span>MEAT CONNOISSEUR</span><span class="th-cobrand-sep">|</span>
                <span>WARE LOG</span>
            </div>
        </footer>
    </div>
</div>

<script src="{{ asset('vendor/lucide.min.js') }}"></script>
<script src="{{ asset('vendor/chart.umd.min.js') }}"></script>
<script src="{{ asset('js/teamhub.js') }}"></script>
@stack('scripts')
</body>
</html>
