<?php

namespace App\Http\Controllers;

use App\Support\ContentOverrides;

/** /robots.txt and /sitemap.xml, built from the saved pages and the admin's published / noindex switches. */
class SeoFilesController extends Controller
{
    public function robots()
    {
        $origin = request()->getSchemeAndHttpHost();
        $txt = \App\Support\Indexing::off()
            ? "User-agent: *\nDisallow: /\n"
            : "User-agent: *\nDisallow: /admin\nDisallow: /wp-admin/\nAllow: /wp-admin/admin-ajax.php\n\nSitemap: $origin/sitemap.xml\n";

        return response($txt)->header('Content-Type', 'text/plain; charset=UTF-8');
    }

    public function sitemap()
    {
        $origin = request()->getSchemeAndHttpHost();
        $base = resource_path('mirror');
        $d = ContentOverrides::data();
        $urls = [];
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($base, \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) {
            if ($f->getFilename() !== 'index.html') {
                continue;
            }
            $path = trim(str_replace('\\', '/', substr($f->getPath(), strlen($base))), '/');
            // not for search results: duplicates of the home page, dated archives, page 2+ of lists, the thank-you page, the off-brand leftover
            if ($path === 'index' || $path === 'thank-you' || $path === 'explore-ireland' || $path === 'privacy-policies' || preg_match('~^\d{4}/|/page/\d+$~', $path)) {
                continue;
            }
            $row = preg_match('~^package/([^/]+)$~', $path, $m) ? ($d['packages'][$m[1]] ?? null) : ($d['pages'][$path] ?? null);
            if ($row && (! $row['is_published'] || ! empty($row['noindex']))) {
                continue;
            }
            $urls[$path] = date('Y-m-d', $f->getMTime());
        }
        ksort($urls);
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
        foreach ($urls as $path => $mod) {
            $xml .= '<url><loc>'.htmlspecialchars($origin.'/'.($path === '' ? '' : $path.'/')).'</loc><lastmod>'.$mod.'</lastmod></url>'."\n";
        }

        return response($xml.'</urlset>')->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
