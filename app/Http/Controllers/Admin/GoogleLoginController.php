<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminUser;
use App\Models\SiteSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * "Sign in with Google" for admins. Only an address that already has an admin user can sign in (nobody is created here),
 * and Google must say the address is verified. Client ID and secret: Admin > Site settings > Integrations.
 */
class GoogleLoginController extends Controller
{
    public static function enabled(): bool
    {
        return filled(SiteSetting::get('google_client_id')) && filled(SiteSetting::secret('google_client_secret'));
    }

    private function callback(): string
    {
        return route('admin.google.callback');
    }

    public function redirect(Request $request)
    {
        abort_unless(self::enabled(), 404);
        $state = Str::random(40);
        $request->session()->put('google_state', $state);

        return redirect('https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query([
            'client_id' => SiteSetting::get('google_client_id'), 'redirect_uri' => $this->callback(), 'response_type' => 'code',
            'scope' => 'openid email', 'state' => $state, 'prompt' => 'select_account',
        ]));
    }

    public function callbackAction(Request $request)
    {
        abort_unless(self::enabled(), 404);
        $fail = fn (string $why) => redirect()->route('admin.login')->withErrors(['email' => $why]);
        $state = (string) $request->session()->pull('google_state', '');
        if ($state === '' || ! hash_equals($state, (string) $request->query('state')) || ! $request->filled('code')) {
            return $fail('Google sign-in did not complete. Please try again.');
        }
        $tok = Http::asForm()->timeout(10)->post('https://oauth2.googleapis.com/token', [
            'code' => $request->query('code'), 'client_id' => SiteSetting::get('google_client_id'),
            'client_secret' => SiteSetting::secret('google_client_secret'), 'redirect_uri' => $this->callback(), 'grant_type' => 'authorization_code',
        ]);
        if (! $tok->ok() || ! $tok->json('access_token')) {
            return $fail('Google sign-in did not complete. Please try again.');
        }
        $me = Http::withToken($tok->json('access_token'))->timeout(10)->get('https://openidconnect.googleapis.com/v1/userinfo');
        $email = strtolower((string) $me->json('email'));
        if (! $me->ok() || $email === '' || ! $me->json('email_verified')) {
            return $fail('Google did not give a verified email address.');
        }
        $user = AdminUser::whereRaw('lower(email) = ?', [$email])->first();
        if (! $user) {
            return $fail("{$email} is not an admin user here. Ask an admin to add that address first.");
        }
        Auth::guard('admin')->login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('admin.dashboard'));
    }
}
