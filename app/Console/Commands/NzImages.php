<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

/**
 * Makes lighter copies of the site's pictures (the originals are never touched):
 *  - a .webp next to every large .png (the pages are served pointing at it, see MirrorOptimizer::lighterImages)
 *  - a 768px-wide copy of each page's hero picture that is large, so phones do not download the 1920px one
 * Safe to run again (skips what exists). Needs PHP's GD with WebP; run it on the server too, after the assets are uploaded.
 */
class NzImages extends Command
{
    protected $signature = 'nz:images {--min=30 : only PNGs larger than this many KB} {--hero=150 : only hero pictures larger than this many KB}';
    protected $description = 'Create WebP copies of large PNGs and phone-sized copies of the hero pictures';

    public function handle(): int
    {
        if (! function_exists('imagewebp')) {
            $this->error('PHP GD with WebP support is needed.');

            return self::FAILURE;
        }
        $saved = 0;
        $made = 0;
        foreach (['wp-content/uploads', 'nz-assets'] as $dir) {
            $root = public_path($dir);
            if (! is_dir($root)) { continue; }
            $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));
            foreach ($it as $f) {
                if (strtolower($f->getExtension()) !== 'png' || $f->getSize() < (int) $this->option('min') * 1024) { continue; }
                $out = substr($f->getPathname(), 0, -4).'.webp';
                if (is_file($out)) { continue; }
                $im = @imagecreatefrompng($f->getPathname());
                if (! $im) { continue; }
                imagepalettetotruecolor($im);
                imagealphablending($im, false);
                imagesavealpha($im, true);
                imagewebp($im, $out, 82);
                imagedestroy($im);
                if (filesize($out) > $f->getSize() * 0.8) { @unlink($out); continue; } // not worth it
                $saved += $f->getSize() - filesize($out);
                $made++;
            }
        }
        $this->info("WebP copies made: $made (saves ".round($saved / 1048576, 1).' MB of PNG).');

        $heroes = [];
        foreach (glob(resource_path('mirror/{,*/,*/*/}index.html'), GLOB_BRACE) as $file) {
            if (preg_match_all('~(?:data-dce-background-image-url="|motion-effects-layer\{background-image:url\(&quot;|background-image:url\(")(/wp-content/uploads/[^"&)]+\.(?:webp|jpe?g|png))~i', (string) file_get_contents($file), $m)) {
                foreach ($m[1] as $u) { $heroes[$u] = true; }
            }
        }
        $small = 0;
        foreach (array_keys($heroes) as $url) {
            $file = public_path(ltrim($url, '/'));
            if (! is_file($file) || filesize($file) < (int) $this->option('hero') * 1024 || str_ends_with(strtolower($file), '.png')) { continue; }
            $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
            [$w, $h] = @getimagesize($file) ?: [0, 0];
            if ($w < 1000) { continue; }
            $nh = (int) round($h * 768 / $w);
            $out = preg_replace('~\.'.$ext.'$~i', '-768x'.$nh.'.'.$ext, $file);
            if (glob(preg_replace('~\.'.$ext.'$~i', '-768x*.'.$ext, $file))) { continue; }
            $src = $ext === 'webp' ? @imagecreatefromwebp($file) : @imagecreatefromjpeg($file);
            if (! $src) { continue; }
            $dst = imagescale($src, 768, $nh, IMG_BICUBIC);
            $ext === 'webp' ? imagewebp($dst, $out, 72) : imagejpeg($dst, $out, 72);
            imagedestroy($src); imagedestroy($dst);
            $small++;
        }
        $this->info("Phone-sized hero copies made: $small.");

        return self::SUCCESS;
    }
}
