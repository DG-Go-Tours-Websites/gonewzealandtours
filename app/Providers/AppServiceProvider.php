<?php

namespace App\Providers;

use App\Models\SiteSetting;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        // Admin login: 5 attempts a minute per email + IP. Forms: 6 a minute and 30 an hour per IP.
        RateLimiter::for('admin-login', fn (Request $r) => Limit::perMinute(5)->by(strtolower((string) $r->input('email')).'|'.$r->ip()));
        RateLimiter::for('track', fn (Request $r) => Limit::perMinute(120)->by($r->ip()));
        RateLimiter::for('enquiries', fn (Request $r) => [Limit::perMinute(6)->by($r->ip()), Limit::perHour(30)->by($r->ip())]);

        // Admin views get $site (brand etc.).
        View::composer('admin.*', fn ($view) => $view->with('site', ['brand' => SiteSetting::get('brand_name', 'Go New Zealand Tours')]));
    }
}
