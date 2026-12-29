<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Baseline security headers on every response. A script/style Content-Security-Policy is deliberately not set because
 * the saved pages rely on inline scripts, GTM, GoHighLevel and reCAPTCHA; the policy below limits framing, plugins,
 * <base> hijacking and form targets, which do not need any of them.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        $response->headers->set('Content-Security-Policy', "frame-ancestors 'self'; base-uri 'self'; object-src 'none'; form-action 'self'");
        // HSTS only on the real site: staging hostnames and local testing keep working over plain http.
        if ($request->isSecure() && ! \App\Support\Indexing::off()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }
        if (\App\Support\Indexing::off()) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }
        if ($request->is('admin*')) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
            $response->headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }
}
