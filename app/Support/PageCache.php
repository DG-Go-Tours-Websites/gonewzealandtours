<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

/**
 * Keeps the finished HTML of each public page (after the optimizer, admin edits, SEO tags and carousels) so a visit
 * costs a file read instead of ~0.3 s of PHP. The cache is dropped whenever admin content or settings change
 * (flush(), called from ContentOverrides::forget() and SiteSetting::put()) and whenever a file that shapes the
 * output is edited (their modified times are part of the key).
 */
class PageCache
{
    private const TOKEN = 'nz.pagecache.token';

    private static function dir(): string
    {
        return config('nz.pagecache_dir') ?: storage_path('framework/pagecache'); // the test suite uses its own folder
    }

    /** Hash of everything that decides the output besides the request itself. */
    private static function version(string $path): string
    {
        $files = [
            app_path('Support/MirrorOptimizer.php'), app_path('Support/MirrorPage.php'), app_path('Support/ContentOverrides.php'),
            app_path('Support/ContentFixes.php'), app_path('Support/CardImages.php'), app_path('Support/AltText.php'), app_path('Support/Brand.php'), app_path('Support/A11y.php'), app_path('Support/FormClasses.php'), app_path('Support/Reviews.php'), app_path('Support/Indexing.php'), app_path('Support/LegalFixes.php'), resource_path('mirror-snippets/alt-text.json'), app_path('Support/SeoTags.php'), app_path('Http/Controllers/MirrorController.php'),
            public_path('nz-fixes/fixes.css'), public_path('nz-fixes/fixes.js'), public_path('nz-site/site.js'), public_path('nz-site/site.css'),
            public_path('nz-mobile/mobile-packages.css'), public_path('nz-mobile/mobile-packages.js'),
            \App\Support\MirrorPage::file($path) ?: '',
        ];
        $m = '';
        foreach ($files as $f) {
            $m .= ($f !== '' ? (int) @filemtime($f) : 0).'|';
        }

        return md5($m.Cache::rememberForever(self::TOKEN, fn () => bin2hex(random_bytes(8))).json_encode(config('nz.noindex')).json_encode(config('nz.production_hosts')));
    }

    private static function file(string $path, string $origin): string
    {
        return self::dir().'/'.md5($origin.'|'.$path.'|'.self::version($path)).'.html';
    }

    public static function get(string $path, string $origin): ?string
    {
        $f = self::file($path, $origin);

        return is_file($f) ? (@file_get_contents($f) ?: null) : null;
    }

    public static function put(string $path, string $origin, string $html): void
    {
        if (! is_dir(self::dir())) {
            @mkdir(self::dir(), 0775, true);
        }
        $f = self::file($path, $origin);
        @file_put_contents($f.'.tmp', $html, LOCK_EX);
        @rename($f.'.tmp', $f);
    }

    public static function flush(): void
    {
        Cache::forget(self::TOKEN);
        foreach (glob(self::dir().'/*.html') ?: [] as $f) {
            @unlink($f);
        }
    }
}
