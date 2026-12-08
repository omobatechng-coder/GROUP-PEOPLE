<?php

namespace App\Http\Middleware;

use App\Services\AuditService;
use App\Services\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class EnforceTenantAndSession
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        // Enforce active account status
        if ($user->status !== 'active') {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'Your portal account is currently '.$user->status.'. Please contact Group HR or your Administrator.',
            ]);
        }

        // Enforce inactivity session timeout
        $lastActivity = session('last_activity_ts');
        $timeoutMins = max(10, (int) ($user->session_timeout_minutes ?: 60));
        if ($lastActivity && (time() - $lastActivity) > ($timeoutMins * 60)) {
            AuditService::log('auth.session_timeout', "Session expired due to inactivity for {$user->email}", null, null, null, null, $user->id);
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('status', 'Your session expired due to inactivity. Please sign in again.');
        }
        session(['last_activity_ts' => time()]);

        // Enforce MFA verification if user has MFA enabled
        if ($user->mfa_enabled && ! session('mfa_verified') && ! $request->routeIs('mfa.*') && ! $request->routeIs('logout')) {
            return redirect()->route('mfa.challenge');
        }

        // Share tenant context & navigation helpers with views
        $tenant = app(TenantContext::class);
        $user->loadMissing(['roleAssignments.role', 'roleAssignments.company', 'roleAssignments.department', 'person']);

        View::share('tenant', $tenant);
        View::share('currentUser', $user);
        View::share('accessibleCompanies', $tenant->accessibleCompanies());
        View::share('activeCompanyId', $tenant->activeCompanyId());
        View::share('activeCompany', $tenant->activeCompany());

        return $next($request);
    }
}
