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

        $file = resource_path('mirror/'.($path === '' ? 'index' : $path).'/index.html');
        // A package added in the admin has no saved page: it shows its template page with its own title.
        if (! is_file($file) && preg_match('~^package/([^/]+)$~', $path, $m) && ($tpl = ContentOverrides::templateFor($m[1]))) {
            $file = resource_path('mirror/package/'.$tpl.'/index.html');
        }
        abort_unless(is_file($file), 404);
        abort_if(! $live && ContentOverrides::isUnpublished($path), 404);

        $html = str_replace(['/mirror/', '\\/mirror\\/'], ['/', '\\/'], (string) file_get_contents($file));

        if (! $live) {
            // Serve-time clean-up for PageSpeed (trackers out, local images, canonical, fixes).
            $html = \App\Support\MirrorOptimizer::optimize($html, '/'.$path.($path === '' ? '' : '/'), request()->getSchemeAndHttpHost());
            // Forms post to this site (not the original owner's), so enquiries reach the admin inbox.
            $html = preg_replace('~("adminAjax":")https?:(?:\\\\?/){2}[^"]*?wp-admin(?:\\\\?/)admin-ajax\.php~', '${1}/wp-admin/admin-ajax.php', $html);
            // Admin edits.
            $html = ContentOverrides::apply($html, $path);
        }

        // Phone package carousels (public/nz-mobile): the one deliberate change to the copy; wider screens render exactly as the live site.
        if (! $live && ! in_array('mob', explode(',', (string) request()->query('nzoff', '')), true)) {
            $v = @filemtime(public_path('nz-mobile/mobile-packages.js'));
            $html = preg_replace('~</head>~i', '<link rel="stylesheet" href="/nz-mobile/mobile-packages.css?v='.$v.'"></head>', $html, 1);
            $html = preg_replace('~</body>~i', '<script src="/nz-mobile/mobile-packages.js?v='.$v.'" defer></script></body>', $html, 1);
        }

        return response($html)->header('Content-Type', 'text/html; charset=UTF-8');
    }
}
