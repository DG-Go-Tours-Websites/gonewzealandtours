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

        return response($html)->header('Content-Type', 'text/html; charset=UTF-8');
    }
}
