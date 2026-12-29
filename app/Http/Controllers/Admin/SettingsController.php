<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use App\Services\Ghl\GhlClient;
use App\Support\ContentOverrides;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

class SettingsController extends Controller
{
    /** General tab: key => [label, hint, rules]. Keys and tokens are on the Integrations tab. */
    public const FIELDS = [
        'brand_name' => ['Brand name', 'Used in the admin and in notification emails.', 'required|string|max:100'],
        'company_name' => ['Legal company name', '', 'nullable|string|max:150'],
        'phone' => ['Phone shown on the website', 'Replaces the number in the header, footer and contact page, e.g. +1 866-217-7339.', 'nullable|string|max:40'],
        'phone_href' => ['Phone for tap-to-call', 'Used in the tel: links, e.g. +1 866-217-7339.', 'nullable|string|max:40'],
        'email' => ['Public email shown on the website', 'Replaces the email address in the footer and contact page.', 'nullable|email|max:150'],
        'address' => ['Office address shown in the footer', 'Separate lines with a comma, e.g. 12 Queen Street, Auckland 1010. Empty = the address on the live site.', 'nullable|string|max:300'],
        'social_facebook' => ['Facebook URL', 'Replaces the Facebook link everywhere.', 'nullable|url|max:300'],
        'social_instagram' => ['Instagram URL', 'Replaces the Instagram link everywhere.', 'nullable|url|max:300'],
        'stat_locations' => ['Banner: number of locations', 'The "120 New Zealand Locations" line at the top of the home page. Empty = the live site\'s figure (120).', 'nullable|integer|min:1|max:100000'],
        'stat_tours' => ['Banner: number of tours', 'The "89 Private Tours" line. Empty = the live site\'s figure (89).', 'nullable|integer|min:1|max:100000'],
        'stat_guides' => ['Banner: number of guides', 'The "15 Professional Guides" line. Empty = the live site\'s figure (15).', 'nullable|integer|min:1|max:100000'],
        'google_review_count' => ['Google review count', 'Shown as "Excellent • 182+ reviews". Enter your real Google total; empty leaves the live site\'s figure.', 'nullable|integer|min:1|max:1000000'],
        'notification_emails' => ['Staff notification emails', 'Comma separated. New enquiries are emailed here.', 'nullable|string|max:500'],
    ];

    public function edit()
    {
        return view('admin.settings', [
            'fields' => self::FIELDS,
            'values' => collect(array_keys(self::FIELDS))->mapWithKeys(fn ($k) => [$k => SiteSetting::get($k)])->all(),
        ]);
    }

    public function update(Request $request)
    {
        $rules = collect(self::FIELDS)->map(fn ($f) => is_array($f[2]) ? $f[2] : explode('|', $f[2]))->all();
        $data = $request->validate($rules);

        foreach (array_keys(self::FIELDS) as $key) {
            SiteSetting::put($key, isset($data[$key]) ? strip_tags($data[$key]) : null);
        }

        ContentOverrides::forget();

        return back()->with('status', 'Settings saved. Phone, email and social links are live on the website now.');
    }

    /**
     * "Speed up the site" / "Clear caches": the same as `php artisan optimize` and `optimize:clear`, for hosting
     * where the command line is not available.
     */
    public function caches(Request $request)
    {
        $action = $request->validate(['action' => ['required', 'in:build,clear']])['action'];
        try {
            Artisan::call($action === 'build' ? 'optimize' : 'optimize:clear');
            ContentOverrides::forget();
        } catch (\Throwable $e) {
            report($e);

            return back()->with('status', 'That did not work on this server ('.class_basename($e).'). The site keeps working as before.');
        }

        return back()->with('status', $action === 'build' ? 'Done: settings, routes and page templates are now cached.' : 'Done: all caches cleared.');
    }

    /** reCAPTCHA and GoHighLevel. Secrets are write-only: stored encrypted and never sent back to the browser. */
    public function integrations()
    {
        return view('admin.integrations', [
            'values' => ['recaptcha_site_key' => SiteSetting::get('recaptcha_site_key'), 'ghl_location_id' => SiteSetting::get('ghl_location_id'), 'chat_widget_id' => SiteSetting::get('chat_widget_id'), 'google_client_id' => SiteSetting::get('google_client_id')],
            'secrets' => [
                'recaptcha_secret_key' => $this->source(SiteSetting::secret('recaptcha_secret_key'), config('nz.recaptcha.secret_key')),
                'ghl_api_token' => $this->source(SiteSetting::secret('ghl_api_token'), config('nz.ghl.token')),
                'google_client_secret' => $this->source(SiteSetting::secret('google_client_secret'), null),
            ],
            'googleCallback' => route('admin.google.callback'),
            'ghlOn' => GhlClient::enabled(),
        ]);
    }

    public function updateIntegrations(Request $request, GhlClient $ghl)
    {
        $data = $request->validate([
            'recaptcha_site_key' => ['nullable', 'string', 'max:100'],
            'recaptcha_secret_key' => ['nullable', 'string', 'max:100'],
            'ghl_api_token' => ['nullable', 'string', 'max:500'],
            'ghl_location_id' => ['nullable', 'alpha_num', 'max:100'],
            'chat_widget_id' => ['nullable', 'alpha_num', 'max:60'],
            'google_client_id' => ['nullable', 'string', 'max:200'],
            'google_client_secret' => ['nullable', 'string', 'max:200'],
            'remove' => ['nullable', 'array'],
            'remove.*' => ['in:recaptcha_secret_key,ghl_api_token,google_client_secret'],
        ]);

        SiteSetting::put('recaptcha_site_key', trim((string) ($data['recaptcha_site_key'] ?? '')) ?: null);
        SiteSetting::put('ghl_location_id', trim((string) ($data['ghl_location_id'] ?? '')) ?: null);
        SiteSetting::put('chat_widget_id', (string) ($data['chat_widget_id'] ?? '')); // empty switches the chat off
        SiteSetting::put('google_client_id', trim((string) ($data['google_client_id'] ?? '')) ?: null);
        foreach (['recaptcha_secret_key', 'ghl_api_token', 'google_client_secret'] as $key) {
            if (in_array($key, $data['remove'] ?? [], true)) {
                SiteSetting::putSecret($key, null);
            } elseif (filled($data[$key] ?? null)) {
                SiteSetting::putSecret($key, trim($data[$key]));
            }
        }
        $ghl->forgetFieldCache(); // another account has other custom field ids

        return back()->with('status', 'Integration settings saved.');
    }

    private function source(?string $saved, ?string $env): string
    {
        return filled($saved) ? 'saved here' : (filled($env) ? 'set in .env' : 'not set');
    }
}
