<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Enquiry;
use App\Models\SiteSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $days = in_array((int) $request->query('days'), [7, 30, 90], true) ? (int) $request->query('days') : 30;
        $from = now()->subDays($days - 1)->startOfDay();

        $rows = Enquiry::where('created_at', '>=', $from)->get(['id', 'status', 'form_name', 'package_name', 'tracking', 'created_at']);
        $source = fn ($e) => $e->tracking['utm_source'] ?? (! empty($e->tracking['gclid']) ? 'google' : null);
        $touch = function ($e) use ($source) {
            $s = $source($e);
            return $s ? $s.(! empty($e->tracking['utm_medium']) ? ' / '.$e->tracking['utm_medium'] : (! empty($e->tracking['gclid']) ? ' / cpc' : '')) : 'Direct';
        };
        $top = fn ($c, $n = 5) => $c->filter()->countBy()->sortDesc()->take($n);

        $perDay = [];
        for ($i = 0; $i < $days; $i++) { $perDay[$from->copy()->addDays($i)->toDateString()] = 0; }
        foreach ($rows as $e) { $d = $e->created_at->toDateString(); if (isset($perDay[$d])) { $perDay[$d]++; } }

        $statuses = array_fill_keys(['new', 'contacted', 'quoted', 'won', 'lost'], 0);
        foreach ($rows->countBy('status') as $k => $v) { if (isset($statuses[$k])) { $statuses[$k] = $v; } }

        $ads = $rows->filter(fn ($e) => ! empty($e->tracking['gclid']) || in_array(strtolower((string) ($e->tracking['utm_medium'] ?? '')), ['cpc', 'ppc', 'paid'], true))->count();
        $newAll = Enquiry::where('status', 'new')->count();
        $recaptcha = (SiteSetting::get('recaptcha_site_key') ?: config('nz.recaptcha.site_key')) && (SiteSetting::secret('recaptcha_secret_key') ?: config('nz.recaptcha.secret_key'));
        $ghl = (SiteSetting::secret('ghl_api_token') ?: config('nz.ghl.token')) && (SiteSetting::get('ghl_location_id') ?: config('nz.ghl.location_id'));

        $visitors = Schema::hasTable('page_views') ? $this->visitors($days) : null;

        return view('admin.dashboard', [
            'visitors' => $visitors,
            'days' => $days,
            'total' => $rows->count(),
            'newInPeriod' => $statuses['new'],
            'newAll' => $newAll,
            'unactioned' => Enquiry::where('status', 'new')->where('created_at', '<', now()->subDay())->count(),
            'ads' => $ads,
            'won' => $statuses['won'],
            'statuses' => $statuses,
            'perDay' => $perDay,
            'sources' => $top($rows->map($touch)),
            'campaigns' => $top($rows->map(fn ($e) => $e->tracking['utm_campaign'] ?? null)),
            'forms' => $top($rows->pluck('form_name')),
            'journeys' => $top($rows->pluck('package_name')),
            'sourceOf' => $touch,
            'recent' => Enquiry::latest()->take(8)->get(),
            'health' => [
                ['ok' => (bool) $recaptcha, 'title' => 'reCAPTCHA keys', 'fix' => route('admin.settings.integrations'), 'hint' => 'Forms are not protected from spam.'],
                ['ok' => (bool) $ghl, 'title' => 'GoHighLevel connected', 'fix' => route('admin.settings.integrations'), 'hint' => 'Enquiries are not sent to GoHighLevel.'],
                ['ok' => (bool) SiteSetting::get('notification_emails'), 'title' => 'Notification email set', 'fix' => route('admin.settings.edit'), 'hint' => 'Nobody is emailed when an enquiry arrives.'],
                ['ok' => (bool) SiteSetting::get('phone'), 'title' => 'Phone number set', 'fix' => route('admin.settings.edit'), 'hint' => 'The site shows the saved number from the old site.'],
                ['ok' => Enquiry::where('ghl_status', 'failed')->count() === 0, 'title' => 'No failed GoHighLevel syncs', 'fix' => route('admin.enquiries.index'), 'hint' => 'Some enquiries did not reach GoHighLevel.'],
            ],
        ]);
    }

    /** Page views and unique visitors from the cookie-free counter (App\Http\Controllers\TrackController). */
    private function visitors(int $days): array
    {
        $pv = fn () => DB::table('page_views');
        $thisMonth = now()->format('Y-m');
        $stat = fn (string $m) => ['views' => $pv()->where('month', $m)->count(), 'unique' => $pv()->where('month', $m)->distinct()->count('visitor')];
        $from = now()->subDays($days - 1)->toDateString();
        $perDay = array_fill_keys(array_map(fn ($i) => now()->subDays($days - 1 - $i)->toDateString(), range(0, $days - 1)), 0);
        foreach ($pv()->where('day', '>=', $from)->selectRaw('day, count(distinct visitor) as n')->groupBy('day')->get() as $r) { $perDay[(string) $r->day] = (int) $r->n; }
        $months = [];
        for ($i = 11; $i >= 0; $i--) { $m = now()->startOfMonth()->subMonths($i)->format('Y-m'); $months[$m] = $stat($m); }

        return [
            'now' => $stat($thisMonth),
            'last' => $stat(now()->startOfMonth()->subMonth()->format('Y-m')),
            'today' => $pv()->where('day', now()->toDateString())->distinct()->count('visitor'),
            'period' => $pv()->where('day', '>=', $from)->distinct()->count('visitor'),
            'perDay' => $perDay,
            'months' => $months,
            'pages' => $pv()->where('day', '>=', $from)->selectRaw('path, count(*) as n')->groupBy('path')->orderByDesc('n')->limit(6)->pluck('n', 'path'),
            'referrers' => $pv()->where('day', '>=', $from)->whereNotNull('referrer')->selectRaw('referrer, count(*) as n')->groupBy('referrer')->orderByDesc('n')->limit(6)->pluck('n', 'referrer'),
            'mobile' => $pv()->where('day', '>=', $from)->where('device', 'mobile')->count(),
            'all' => $pv()->where('day', '>=', $from)->count(),
        ];
    }
}
