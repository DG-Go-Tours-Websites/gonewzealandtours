<?php

namespace App\Http\Middleware;

use App\Models\SiteSetting;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Signs an admin out after a period with no activity (Admin > Site settings > Login security). */
class AdminIdleTimeout
{
    public const DEFAULT_MINUTES = 30;

    public static function minutes(): int
    {
        $m = (int) SiteSetting::get('admin_idle_minutes', self::DEFAULT_MINUTES);

        return $m >= 0 ? $m : self::DEFAULT_MINUTES; // 0 = never
    }

    public function handle(Request $request, Closure $next)
    {
        $limit = self::minutes();
        $last = (int) $request->session()->get('admin_last_seen', time());
        if ($limit > 0 && time() - $last > $limit * 60) {
            Auth::guard('admin')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('admin.login')->withErrors(['email' => 'You were signed out after '.$limit.' minutes without activity. Please sign in again.']);
        }
        $request->session()->put('admin_last_seen', time());

        return $next($request);
    }
}
