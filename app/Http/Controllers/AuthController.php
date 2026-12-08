<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\User;
use App\Services\AuditService;
use App\Services\TotpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        $companies = Company::where('status', 'active')->orderBy('id')->get();

        return view('auth.login', compact('companies'));
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $throttleKey = Str::lower($credentials['email']).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            AuditService::log('auth.rate_limited', "Login rate limit triggered for {$credentials['email']}");

            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors(['email' => "Too many failed sign-in attempts. Please wait {$seconds} seconds before trying again."]);
        }

        $remember = $request->boolean('remember');

        if (! Auth::attempt($credentials, $remember)) {
            RateLimiter::hit($throttleKey, 120);
            AuditService::log('auth.failed_login', "Failed login attempt for {$credentials['email']}");

            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors(['email' => 'The email address or password you entered is incorrect.']);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();

        /** @var User $user */
        $user = Auth::user();
        if ($user->status !== 'active') {
            Auth::logout();
            $request->session()->invalidate();

            return back()->withErrors(['email' => 'This account is '.$user->status.'. Contact your administrator.']);
        }

        $user->update([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ]);

        session([
            'last_activity_ts' => time(),
            'mfa_verified' => ! $user->mfa_enabled,
        ]);

        AuditService::log('auth.login', "User {$user->email} signed into TEAMHUB", $user, null, null, null, $user->id);

        if ($user->mfa_enabled) {
            return redirect()->route('mfa.challenge');
        }

        // Role-based landing page
        if ($user->isEmployeeOnly() && $user->person_id) {
            return redirect()->route('employees.show', $user->person_id);
        }

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = Auth::user();
        if ($user) {
            AuditService::log('auth.logout', "User {$user->email} signed out", $user, null, null, null, $user->id);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'You have been securely signed out of TEAMHUB.');
    }

    public function showForgotPassword(): View
    {
        return view('auth.forgot-password');
    }

    public function sendResetNotice(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email']]);
        AuditService::log('auth.password_reset_requested', "Password reset requested for {$data['email']}");

        return back()->with('status', 'If an active portal account matches that email, password recovery instructions have been logged for your administrator / configured SMTP relay.');
    }

    public function showInvitation(string $token): View|RedirectResponse
    {
        $user = User::where('invitation_token', $token)->first();
        if (! $user || ($user->invitation_expires_at && $user->invitation_expires_at->isPast())) {
            return redirect()->route('login')->withErrors(['email' => 'This account invitation link is invalid or has expired.']);
        }

        return view('auth.accept-invitation', compact('user', 'token'));
    }

    public function acceptInvitation(Request $request, string $token): RedirectResponse
    {
        $user = User::where('invitation_token', $token)->firstOrFail();

        $data = $request->validate([
            'password' => ['required', 'string', 'min:10', 'confirmed'],
        ]);

        $user->update([
            'password' => Hash::make($data['password']),
            'status' => 'active',
            'invitation_token' => null,
            'invitation_expires_at' => null,
            'email_verified_at' => now(),
        ]);

        AuditService::log('user.invitation_accepted', "User {$user->email} activated portal account via invitation", $user, null, null, null, $user->id);

        return redirect()->route('login')->with('status', 'Your TEAMHUB account is now active. Please sign in.');
    }

    public function showMfaChallenge(): View|RedirectResponse
    {
        $user = Auth::user();
        if (! $user || ! $user->mfa_enabled) {
            return redirect()->route('dashboard');
        }

        return view('auth.mfa-challenge', compact('user'));
    }

    public function verifyMfaChallenge(Request $request, TotpService $totp): RedirectResponse
    {
        $request->validate(['code' => ['required', 'string']]);
        /** @var User $user */
        $user = Auth::user();

        if (! $user->mfa_secret || ! $totp->verifyCode($user->mfa_secret, $request->input('code'))) {
            AuditService::log('auth.mfa_failed', "Invalid MFA code submitted for {$user->email}", $user);

            return back()->withErrors(['code' => 'Invalid 6-digit authenticator code. Please try again.']);
        }

        session(['mfa_verified' => true]);
        AuditService::log('auth.mfa_verified', "MFA verification succeeded for {$user->email}", $user);

        return redirect()->intended(route('dashboard'));
    }

    public function showMfaSetup(TotpService $totp): View
    {
        /** @var User $user */
        $user = Auth::user();
        $secret = session('pending_mfa_secret');
        if (! $secret) {
            $secret = $user->mfa_secret ?: $totp->generateSecret();
            session(['pending_mfa_secret' => $secret]);
        }
        $uri = $totp->getProvisioningUri($user->email, $secret, 'TEAMHUB');
        $demoCurrentCode = config('teamhub.demo_mode') ? $totp->getCurrentCode($secret) : null;

        return view('auth.mfa-setup', compact('user', 'secret', 'uri', 'demoCurrentCode'));
    }

    public function enableMfa(Request $request, TotpService $totp): RedirectResponse
    {
        $request->validate(['code' => ['required', 'string']]);
        /** @var User $user */
        $user = Auth::user();
        $secret = session('pending_mfa_secret');

        if (! $secret || ! $totp->verifyCode($secret, $request->input('code'))) {
            return back()->withErrors(['code' => 'Verification code did not match. Ensure your authenticator clock is synced.']);
        }

        $user->update([
            'mfa_secret' => $secret,
            'mfa_enabled' => true,
            'mfa_confirmed_at' => now(),
        ]);

        session()->forget('pending_mfa_secret');
        session(['mfa_verified' => true]);
        AuditService::log('auth.mfa_enabled', "Enabled TOTP multi-factor authentication for {$user->email}", $user);

        return redirect()->route('settings.index')->with('success', 'Multi-factor authentication (TOTP) is now enabled on your account.');
    }

    public function disableMfa(Request $request): RedirectResponse
    {
        $request->validate(['password' => ['required', 'string']]);
        /** @var User $user */
        $user = Auth::user();

        if (! Hash::check($request->input('password'), $user->password)) {
            return back()->withErrors(['password' => 'Incorrect current password.']);
        }

        $user->update([
            'mfa_enabled' => false,
            'mfa_secret' => null,
            'mfa_confirmed_at' => null,
        ]);

        AuditService::log('auth.mfa_disabled', "Disabled TOTP MFA for {$user->email}", $user);

        return redirect()->route('settings.index')->with('success', 'Multi-factor authentication has been disabled.');
    }
}
