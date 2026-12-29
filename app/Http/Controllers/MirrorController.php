<?php

namespace App\Http\Controllers;

use App\Support\ContentOverrides;

/**
 * Serves the exact static copy of gonewzealandtours.com (made by scripts/source-import/mirror-live.mjs): the pages are in
 * resources/mirror/<path>/index.html, the assets (wp-content, wp-includes) in public/. The saved pages link to "/mirror/..."
 * for page URLs; they are served at the live site's own paths, so that prefix is removed here.
 * Admin edits are applied on the way out (App\Support\ContentOverrides); ?nz=live serves the page exactly as saved.
 */
class MirrorController extends Controller
{
    public function __invoke(?string $path = null)
    {
        $path = trim((string) $path, '/');
        abort_if(str_contains($path, '..'), 404);
        $live = request()->query('nz') === 'live';

        // /index/ is a second copy of the home page; send it to the one address.
        if ($path === 'index') {
            return response('', 301)->header('Location', '/');
        }
        // the second, empty privacy page
        if ($path === 'privacy-policies') {
            return response('', 301)->header('Location', '/privacy-policy/');
        }
        abort_unless(\App\Support\MirrorPage::file($path), 404);
        // WordPress sends /blog to /blog/ (a permanent redirect); the saved pages live at the slash address.
        if ($path !== '' && ! str_ends_with(request()->getPathInfo(), '/')) {
            // (a plain redirect() would strip the trailing slash again)
            return response('', 301)->header('Location', request()->getPathInfo().'/'.(request()->getQueryString() ? '?'.request()->getQueryString() : ''));
        }
        abort_if(! $live && ContentOverrides::isUnpublished($path), 404);

        // Finished pages are kept on disk (App\Support\PageCache) until content, settings or the code behind them change.
        $origin = request()->getSchemeAndHttpHost();
        $cacheable = ! $live && request()->getQueryString() === null;
        if ($cacheable && ($hit = \App\Support\PageCache::get($path, $origin)) !== null) {
            return $this->respond($hit);
        }

        $html = \App\Support\MirrorPage::base($path, request()->getSchemeAndHttpHost(), ! $live);

        if (! $live) {
            // Admin edits.
            $html = ContentOverrides::apply($html, $path);
            // Contact details, banner figures and heading outline (App\Support\ContentFixes).
            $html = \App\Support\ContentFixes::apply($html);
            // Fixed oai-* class names on the form inputs (App\Support\FormClasses).
            if (! in_array('oai', explode(',', (string) request()->query('nzoff', '')), true)) {
                $html = \App\Support\FormClasses::apply($html);
            }
            // The reviews section, built from Admin > Testimonials (App\Support\Reviews).
            if (! in_array('reviews', explode(',', (string) request()->query('nzoff', '')), true)) {
                $html = \App\Support\Reviews::apply($html, $path);
            }
            // Corrections to the privacy policy and terms (App\Support\LegalFixes).
            $html = \App\Support\LegalFixes::apply($html, $path);
            // Share previews and structured data, built from the page's final title and description.
            $html = \App\Support\SeoTags::add($html, $path, request()->getSchemeAndHttpHost());
            // Staging, local and pre-launch addresses are never indexed (App\Support\Indexing): a robots meta tag on every page, plus the X-Robots-Tag header.
            if (\App\Support\Indexing::off()) {
                $html = preg_replace('~<meta[^>]+name=["\']robots["\'][^>]*>~i', '', $html);
                $html = preg_replace('~</head>~i', '<meta name="robots" content="noindex, nofollow"></head>', $html, 1);
            }
            // The saved HTML carries the original site's reCAPTCHA key, which only works on the original domain. Use ours.
            if ($key = \App\Services\Recaptcha::siteKey()) {
                $html = str_replace('6LdO4HUsAAAAAAINMCCLTixdCWIbGhdJ0DHDgv2E', $key, $html);
            }
        }

        // Phone package carousels (public/nz-mobile): the one deliberate change to the copy; wider screens render exactly as the live site.
        if (! $live && ! in_array('mob', explode(',', (string) request()->query('nzoff', '')), true)) {
            $v = @filemtime(public_path('nz-mobile/mobile-packages.js'));
            $html = preg_replace_callback('~</head>~i', fn () => (in_array('crit', explode(',', (string) request()->query('nzoff', '')), true) ? '<link rel="stylesheet" href="/nz-mobile/mobile-packages.css?v='.$v.'">' : '<style>'.@file_get_contents(public_path('nz-mobile/mobile-packages.css')).'</style>').'</head>', $html, 1);
            $html = preg_replace('~</body>~i', '<script src="/nz-mobile/mobile-packages.js?v='.$v.'" defer></script></body>', $html, 1);
        }

        if ($cacheable) {
            \App\Support\PageCache::put($path, $origin, $html);
        }

        return $this->respond($html);
    }

    /** Sends the page with an ETag so a repeat visit can be answered with a 304. */
    private function respond(string $html)
    {
        $r = response($html)->header('Content-Type', 'text/html; charset=UTF-8')->setEtag(md5($html));
        // The browser re-checks on every visit (the ETag answers 304 when nothing changed), so admin edits show immediately.
        $r->headers->set('Cache-Control', 'no-cache');
        $r->isNotModified(request());

        return $r;
    }
}
