<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use App\Services\LoginGuard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Admin > Site settings > Login security: lock-out rules, who is told, and who is currently locked out. */
class LoginSecurityController extends Controller
{
    public function edit(Request $request)
    {
        return view('admin.security', [
            'values' => LoginGuard::settings() + ['idle' => \App\Http\Middleware\AdminIdleTimeout::minutes()],
            'locked' => LoginGuard::locked(),
            'recent' => DB::table('login_attempts')->where('created_at', '>=', now()->subHours(24))->orderByDesc('created_at')->limit(15)->get(),
            'myIp' => (string) $request->ip(),
            'fallback' => (string) SiteSetting::get('notification_emails'),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'lockout_attempts' => ['required', 'integer', 'between:2,20'],
            'lockout_minutes' => ['required', 'integer', 'between:1,1440'],
            'admin_idle_minutes' => ['required', 'integer', 'between:0,1440'],
            'lockout_alert_emails' => ['nullable', 'string', 'max:500', function ($attr, $value, $fail) {
                foreach (array_filter(array_map('trim', explode(',', (string) $value))) as $email) {
                    if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        $fail("\"{$email}\" is not a valid email address.");
                    }
                }
            }],
        ]);
        SiteSetting::put('lockout_attempts', (string) $data['lockout_attempts']);
        SiteSetting::put('lockout_minutes', (string) $data['lockout_minutes']);
        SiteSetting::put('admin_idle_minutes', (string) $data['admin_idle_minutes']);
        SiteSetting::put('lockout_alert_emails', trim((string) ($data['lockout_alert_emails'] ?? '')) ?: null);

        return back()->with('status', 'Login security saved.');
    }

    public function unblock(Request $request)
    {
        $ip = (string) $request->validate(['ip' => ['required', 'string', 'max:45']])['ip'];
        LoginGuard::unblock($ip);

        return back()->with('status', "{$ip} can sign in again.");
    }
}
