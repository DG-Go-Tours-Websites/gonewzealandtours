<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\LoginGuard;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin()
    {
        return Auth::guard('admin')->check() ? redirect()->route('admin.dashboard') : view('admin.login');
    }

    /**
     * Throttled by the `admin-login` rate limiter (5 attempts a minute per email + IP), and by LoginGuard:
     * too many wrong passwords lock the IP address out (see Admin > Site settings > Login security).
     */
    public function login(Request $request)
    {
        $credentials = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);
        $ip = (string) $request->ip();

        // A locked-out address cannot sign in at all, even with the right password.
        if ($until = LoginGuard::lockedUntil($ip)) {
            return back()->withInput($request->only('email'))->withErrors(['email' => self::lockedMessage($until)]);
        }

        if (! Auth::guard('admin')->attempt($credentials, $request->boolean('remember'))) {
            $lockedNow = LoginGuard::recordFailure($ip, $credentials['email']);

            return back()->withInput($request->only('email'))->withErrors(['email' => $lockedNow ? self::lockedMessage($lockedNow) : 'Those details do not match our records.']);
        }

        LoginGuard::clear($ip);
        $request->session()->regenerate();

        return redirect()->intended(route('admin.dashboard'));
    }

    private static function lockedMessage(Carbon $until): string
    {
        $mins = max(1, (int) ceil(now()->diffInSeconds($until, false) / 60));
        $when = $mins >= 120 ? round($mins / 60).' hours' : $mins.' minute'.($mins === 1 ? '' : 's');

        return "Too many failed attempts. Try again in {$when}.";
    }

    public function logout(Request $request)
    {
        Auth::guard('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
