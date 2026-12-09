<?php

namespace App\Services;

use App\Models\SiteSetting;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Brute-force protection for the admin login. After too many wrong passwords from one IP address the address is
 * locked out; each repeat doubles the lock (capped at 24 hours) and the IP is emailed to the people chosen in
 * Admin > Site settings > Login security.
 */
class LoginGuard
{
    public const WINDOW_MINUTES = 15;   // failures are counted over this long
    public const MAX_LOCK_MINUTES = 1440;
    private const STRIKES_FORGOTTEN_AFTER_DAYS = 7;

    /** @return array{attempts:int,minutes:int,emails:string} */
    public static function settings(): array
    {
        return [
            'attempts' => max(2, min(20, (int) (SiteSetting::get('lockout_attempts') ?: 3))),
            'minutes' => max(1, min(self::MAX_LOCK_MINUTES, (int) (SiteSetting::get('lockout_minutes') ?: 30))),
            'emails' => (string) SiteSetting::get('lockout_alert_emails', ''),
        ];
    }

    /** The people who get the alert: the chosen addresses, else the enquiry notification addresses. */
    public static function recipients(): array
    {
        $list = self::settings()['emails'] ?: (string) SiteSetting::get('notification_emails');

        return array_values(array_filter(array_map('trim', explode(',', $list)), fn ($e) => filter_var($e, FILTER_VALIDATE_EMAIL)));
    }

    public static function lockedUntil(string $ip): ?Carbon
    {
        $until = DB::table('login_lockouts')->where('ip', $ip)->value('locked_until');

        return $until && Carbon::parse($until)->isFuture() ? Carbon::parse($until) : null;
    }

    /** Records a wrong password. Returns the lock-out end time when this failure locked the address. */
    public static function recordFailure(string $ip, ?string $email): ?Carbon
    {
        $now = now();
        DB::table('login_attempts')->insert(['ip' => $ip, 'email' => $email ? mb_substr($email, 0, 190) : null, 'created_at' => $now]);
        DB::table('login_attempts')->where('created_at', '<', $now->copy()->subDays(30))->delete();

        $s = self::settings();
        $recent = DB::table('login_attempts')->where('ip', $ip)->where('created_at', '>=', $now->copy()->subMinutes(self::WINDOW_MINUTES))->count();
        if ($recent < $s['attempts']) {
            return null;
        }

        $row = DB::table('login_lockouts')->where('ip', $ip)->first();
        $strikes = $row ? (int) $row->strikes : 0;
        if ($row && $row->last_locked_at && Carbon::parse($row->last_locked_at)->lt($now->copy()->subDays(self::STRIKES_FORGOTTEN_AFTER_DAYS))) {
            $strikes = 0;
        }
        $minutes = (int) min(self::MAX_LOCK_MINUTES, $s['minutes'] * (2 ** $strikes));
        $until = $now->copy()->addMinutes($minutes);

        DB::table('login_lockouts')->updateOrInsert(['ip' => $ip], ['strikes' => $strikes + 1, 'locked_until' => $until, 'last_locked_at' => $now, 'updated_at' => $now, 'created_at' => $row->created_at ?? $now]);
        DB::table('login_attempts')->where('ip', $ip)->delete();
        self::alert($ip, $email, $minutes, $until, $strikes + 1);

        return $until;
    }

    /** A correct password clears the address's slate. */
    public static function clear(string $ip): void
    {
        DB::table('login_attempts')->where('ip', $ip)->delete();
        DB::table('login_lockouts')->where('ip', $ip)->delete();
    }

    public static function unblock(string $ip): void
    {
        self::clear($ip);
    }

    /** @return \Illuminate\Support\Collection<int,object> */
    public static function locked()
    {
        return DB::table('login_lockouts')->where('locked_until', '>', now())->orderByDesc('locked_until')->get()
            ->each(fn ($r) => $r->locked_until = Carbon::parse($r->locked_until));
    }

    private static function alert(string $ip, ?string $email, int $minutes, Carbon $until, int $strikes): void
    {
        $to = self::recipients();
        if (! $to) {
            return;
        }
        $brand = SiteSetting::get('brand_name') ?: 'Go New Zealand Tours';
        $body = "Too many wrong passwords were entered on the {$brand} admin login.\n\n"
            ."IP address: {$ip}\n"
            .'Email tried: '.($email ?: 'unknown')."\n"
            ."Locked out for: {$minutes} minutes (until ".$until->format('j M Y, H:i').' '.config('app.timezone').")\n"
            ."Times locked out: {$strikes}\n\n"
            ."If this was you, sign in from another network or use Admin > Site settings > Login security > Unblock.\n";
        try {
            Mail::raw($body, fn ($m) => $m->to($to)->subject("[{$brand}] Admin login locked: {$ip}"));
        } catch (\Throwable $e) {
            Log::warning('Lock-out alert email failed: '.$e->getMessage());
        }
    }
}
