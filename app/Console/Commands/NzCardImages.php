<?php

namespace App\Console\Commands;

use App\Support\CardImages;
use Illuminate\Console\Command;

/** Makes the 960px copies of the package-card pictures (see App\Support\CardImages). Safe to run again; originals are never touched. */
class NzCardImages extends Command
{
    protected $signature = 'nz:card-images';
    protected $description = 'Create 960px WebP copies of the package-card pictures';

    public function handle(): int
    {
        if (! function_exists('imagewebp')) { $this->error('PHP GD with WebP support is needed.'); return self::FAILURE; }
        $urls = [];
        foreach (json_decode((string) @file_get_contents(resource_path('mirror-snippets/image-widths.json')), true) ?: [] as $page => $_) {
            foreach (CardImages::smallUrls($page) as $u) { $urls[$u] = true; }
        }
        foreach (glob(resource_path('mirror/{,*/,*/*/,*/*/*/}index.html'), GLOB_BRACE) as $file) {
            foreach (CardImages::cardUrls((string) file_get_contents($file)) as $u) { $urls[$u] = true; }
        }
        $wide = [];
        foreach (json_decode((string) @file_get_contents(resource_path('mirror-snippets/image-widths.json')), true) ?: [] as $page => $_) {
            foreach (CardImages::wideUrls($page) as $u) { $wide[$u] = true; }
        }
        $made = 0; $saved = 0; $before = 0;
        foreach (array_keys($urls) as $u) {
            $src = public_path(ltrim(rawurldecode($u), '/'));
            if (is_file($src)) { $before += filesize($src); }
            if (($s = CardImages::make($u)) !== null) { $made++; $saved += $s; }
        }
        $wmade = 0; $wsaved = 0;
        foreach (array_keys($wide) as $u) {
            if (($s = CardImages::make($u, CardImages::WIDE)) !== null) { $wmade++; $wsaved += $s; }
        }
        $this->info(count($wide).' large banner pictures found; '.$wmade.' 1440px copies made, saving '.round($wsaved / 1048576, 1).' MB per full set.');
        $this->info(count($urls).' card pictures found ('.round($before / 1048576, 1).' MB); '.$made.' copies made, saving '.round($saved / 1048576, 1).' MB per full set.');

        return self::SUCCESS;
    }
}
