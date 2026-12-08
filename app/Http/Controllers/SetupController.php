<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use App\Models\UserRoleAssignment;
use App\Services\AuditService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class SetupController extends Controller
{
    public function show(): View|RedirectResponse
    {
        // Permanently close setup once the first administrator account exists
        if (User::count() > 0) {
            return redirect()->route('login');
        }

        $requiresSecret = ! empty(config('teamhub.setup_secret'));

        return view('auth.setup', compact('requiresSecret'));
    }

    public function store(Request $request): RedirectResponse
    {
        // Hard server-side lock: refuse if ANY user already exists
        if (User::count() > 0) {
            abort(403, 'Initial owner setup has already been completed and is permanently closed.');
        }

        $throttleKey = 'owner-setup|'.$request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()->withErrors(['setup_secret' => "Too many attempts. Please wait {$seconds} seconds."]);
        }

        $expectedSecret = (string) config('teamhub.setup_secret', '');
        if ($expectedSecret === '' && app()->environment('production')) {
            return back()->withErrors([
                'setup_secret' => 'TEAMHUB_SETUP_SECRET must be set in your server / Render Dashboard environment variables before initializing the owner account in production.',
            ]);
        }

        $rules = [
            'name' => ['required', 'string', 'max:140'],
            'email' => ['required', 'email', 'max:160', 'unique:users,email'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ];
        if ($expectedSecret !== '') {
            $rules['setup_secret'] = ['required', 'string'];
        }

        $data = $request->validate($rules);

        if ($expectedSecret !== '' && ! hash_equals($expectedSecret, (string) ($data['setup_secret'] ?? ''))) {
            RateLimiter::hit($throttleKey, 300);

            return back()
                ->withInput($request->only('name', 'email'))
                ->withErrors(['setup_secret' => 'Invalid setup secret. Check TEAMHUB_SETUP_SECRET in your server environment settings.']);
        }

        RateLimiter::clear($throttleKey);

        // Ensure baseline companies, roles, and retention policies exist
        if (Role::where('slug', 'group_super_admin')->doesntExist()) {
            (new DatabaseSeeder())->run();
        }

        $owner = DB::transaction(function () use ($data) {
            // Re-check inside transaction to prevent race condition
            if (User::lockForUpdate()->count() > 0) {
                abort(403, 'Initial owner setup has already been completed.');
            }

            $owner = User::create([
                'name' => trim($data['name']),
                'email' => strtolower(trim($data['email'])),
                'password' => Hash::make($data['password']),
                'status' => 'active',
                'email_verified_at' => now(),
                'session_timeout_minutes' => 60,
                'last_login_at' => now(),
                'last_login_ip' => request()->ip(),
            ]);

            $superRole = Role::where('slug', 'group_super_admin')->firstOrFail();
            UserRoleAssignment::create([
                'user_id' => $owner->id,
                'role_id' => $superRole->id,
                'company_id' => null,
            ]);

            return $owner;
        });

        Auth::login($owner);
        $request->session()->regenerate();
        session(['last_activity_ts' => time(), 'mfa_verified' => true]);

        AuditService::log(
            'system.owner_setup_completed',
            "Initial Group Super Administrator account created for {$owner->email}. Setup route permanently closed.",
            $owner,
            null,
            null,
            null,
            $owner->id
        );

        return redirect()->route('dashboard')
            ->with('success', 'Owner account created. Setup is now permanently closed and you have full Group Super Administrator access.');
    }
}
