<?php

namespace App\Http\Controllers;

/**
 * Serves the exact static copy of gonewzealandtours.com (made by scripts/source-import/mirror-live.mjs): the pages are in
 * resources/mirror/<path>/index.html, the assets (wp-content, wp-includes) in public/. The saved pages link to "/mirror/..."
 * for page URLs; they are served at the live site's own paths, so that prefix is removed here.
 */
class MirrorController extends Controller
{
    public function __invoke(?string $path = null)
    {
        $path = trim((string) $path, '/');
        abort_if(str_contains($path, '..'), 404);
        $file = resource_path('mirror/'.($path === '' ? 'index' : $path).'/index.html');
        abort_unless(is_file($file), 404);

        $html = str_replace(['/mirror/', '\\/mirror\\/'], ['/', '\\/'], (string) file_get_contents($file));

        // Serve-time clean-up for PageSpeed (trackers out, local images, canonical, fixes); ?nz=live serves the page exactly as saved.
        if (request()->query('nz') !== 'live') {
            $html = \App\Support\MirrorOptimizer::optimize($html, '/'.$path.($path === '' ? '' : '/'), request()->getSchemeAndHttpHost());
        }

        // Phone package carousels (public/nz-mobile): the one deliberate change to the copy; wider screens render exactly as the live site.
        // ?nz=live serves the page without it (used to compare the copy with the live site).
        if (request()->query('nz') !== 'live' && ! in_array('mob', explode(',', (string) request()->query('nzoff', '')), true)) {
            $v = @filemtime(public_path('nz-mobile/mobile-packages.js'));
            $html = preg_replace('~</head>~i', '<link rel="stylesheet" href="/nz-mobile/mobile-packages.css?v='.$v.'"></head>', $html, 1);
            $html = preg_replace('~</body>~i', '<script src="/nz-mobile/mobile-packages.js?v='.$v.'" defer></script></body>', $html, 1);
        }

        return response($html)->header('Content-Type', 'text/html; charset=UTF-8');
    }
}
