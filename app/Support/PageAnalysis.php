<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

/** The editable items and repeated blocks of a page as served, read once per saved page file (cached). */
class PageAnalysis
{
    /** @return array{items:array,blocks:array} */
    public static function get(string $path, string $origin): array
    {
        $file = MirrorPage::file($path);
        $key = 'nz.analysis.'.md5($path.'|'.$file.'|'.@filemtime($file).'|'.@filemtime(app_path('Support/ContentItems.php')).'|'.@filemtime(app_path('Support/MirrorOptimizer.php')));

        return Cache::remember($key, 86400, fn () => ContentItems::analyze((string) MirrorPage::base($path, $origin)));
    }
}
