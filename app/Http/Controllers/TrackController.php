<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Counts page views for the admin dashboard. Called by public/nz-site/site.js with navigator.sendBeacon, so it also works
 * when the page itself came from a cache. Cookie-free: nothing is stored on the visitor's device, and the database keeps
 * only a one-way hash that is different every month (see the page_views migration).
 */
class TrackController extends Controller
{
    private const BOT = '/bot|crawl|spider|slurp|bing|facebookexternalhit|preview|headless|lighthouse|pagespeed|gtmetrix|pingdom|uptime|monitor|curl|wget|python|java|go-http|axios|node-fetch|scrapy|httpclient/i';

    public function __invoke(Request $request)
    {
        $ua = (string) $request->userAgent();
        $path = (string) $request->input('p', '');
        if ($ua === '' || preg_match(self::BOT, $ua) || $request->header('DNT') === '1' || $request->header('Sec-GPC') === '1') { return response()->noContent(); }
        if ($path === '' || $path[0] !== '/' || str_starts_with($path, '/admin') || strlen($path) > 255) { return response()->noContent(); }
        $path = strtok($path, '?#') ?: '/';

        $ref = parse_url((string) $request->input('r', ''), PHP_URL_HOST) ?: null;
        if ($ref && (str_contains($ref, $request->getHost()) || str_contains($ref, 'gonewzealandtours.com'))) { $ref = null; } // own site is not a source

        try {
            if (! Schema::hasTable('page_views')) { return response()->noContent(); }
            DB::table('page_views')->insert([
                'day' => now()->toDateString(),
                'month' => now()->format('Y-m'),
                'visitor' => substr(hash('sha256', config('app.key').'|'.now()->format('Y-m').'|'.$request->ip().'|'.$ua), 0, 16),
                'path' => $path,
                'referrer' => $ref ? substr($ref, 0, 120) : null,
                'device' => preg_match('/Mobi|Android|iPhone|iPad/i', $ua) ? 'mobile' : 'desktop',
            ]);
        } catch (\Throwable) {
            // counting must never break a page
        }

        return response()->noContent();
    }
}
