<?php

namespace App\Support;

/**
 * The brand orange of the saved site (#ea9216) is too light for text: white on it measures 2.4:1 and orange text on a light
 * background 2.3:1, where WCAG asks for 4.5:1. When a page is served every use of it is swapped for a darker orange
 * (#b15a00: white on it 4.9:1) and the logo and favicon pictures for copies recoloured to match
 * (public/nz-img/brand, made by `php artisan nz:brand-images`). The saved files stay exactly as the live site served them.
 */
class Brand
{
    public const OLD = '#ea9216';
    public const NEW = '#b15a00';

    /** Pictures that carry the old orange, and where their recoloured copies are. */
    public const IMAGES = [
        '/wp-content/uploads/2025/09/main-logo-68c26050f2003.webp',
        '/wp-content/uploads/2025/09/main-logo-68c26050f2003-300x65.webp',
        '/wp-content/uploads/2025/10/main-logo-68c26050f2003.webp',
        '/wp-content/uploads/2025/10/main-logo-68c26050f2003-300x65.webp',
        '/wp-content/uploads/2025/09/main-logo.png',
        '/wp-content/uploads/2025/09/main-logo-300x65.png',
        '/wp-content/uploads/2026/03/logo-high-resolution.png',
        '/wp-content/uploads/2026/03/logo-high-resolution.webp',
        '/wp-content/uploads/2026/03/logo-high-resolution-1024x222.png',
        '/wp-content/uploads/2026/03/logo-high-resolution-1024x222.webp',
        '/wp-content/uploads/2026/03/logo-high-resolution-768x166.png',
        '/wp-content/uploads/2026/03/logo-high-resolution-768x166.webp',
        '/wp-content/uploads/2026/03/logo-high-resolution-300x65.png',
        '/wp-content/uploads/2026/03/logo-high-resolution-300x65.webp',
        '/wp-content/uploads/2025/09/cropped-favicon-3-32x32.png',
        '/wp-content/uploads/2025/09/cropped-favicon-3-180x180.png',
        '/wp-content/uploads/2025/09/cropped-favicon-3-192x192.png',
        '/wp-content/uploads/2025/09/cropped-favicon-3-270x270.png',
    ];

    public static function copyPath(string $url): string
    {
        return '/nz-img/brand/'.substr($url, strlen('/wp-content/uploads/'));
    }

    public static function apply(string $html): string
    {
        // hex (also with an alpha suffix, e.g. #ea921654) and rgb()/rgba() forms
        $html = str_ireplace(self::OLD, self::NEW, $html);
        $html = str_ireplace('%23ea9216', '%23b15a00', $html);
        // the second, brighter orange of some buttons (#ff9e0d) is brought to the same colour
        $html = str_ireplace('#ff9e0d', self::NEW, $html);
        // the light end of the 'Get instant quote' pop-up label gradient (white text on it was 1.9:1): a deeper orange
        $html = str_ireplace('#f6ad55', '#8f4a00', $html);
        $html = preg_replace('~rgba\(\s*255\s*,\s*158\s*,\s*13\s*,~i', 'rgba(177, 90, 0,', $html) ?? $html;
        $html = preg_replace('~rgba?\(\s*234\s*,\s*146\s*,\s*22\s*(,|\))~i', 'rgba(177, 90, 0$1', $html) ?? $html;

        static $has = [];
        $map = [];
        foreach (self::IMAGES as $u) {
            $c = self::copyPath($u);
            $has[$c] ??= is_file(public_path(ltrim($c, '/')));
            if ($has[$c]) { $map[$u] = $c; $map[str_replace('/', '\/', $u)] = str_replace('/', '\/', $c); }
        }

        return $map ? strtr($html, $map) : $html;
    }

    /** Recolour the orange pixels of one picture (keeps shading and transparency). Returns false when the source is missing. */
    public static function recolor(string $url): bool
    {
        $src = public_path(ltrim($url, '/'));
        $out = public_path(ltrim(self::copyPath($url), '/'));
        if (! is_file($src)) { return false; }
        $im = str_ends_with($src, '.png') ? @imagecreatefrompng($src) : @imagecreatefromwebp($src);
        if (! $im) { return false; }
        imagepalettetotruecolor($im); imagealphablending($im, false); imagesavealpha($im, true);
        $w = imagesx($im); $h = imagesy($im);
        $k = [177 / 234, 90 / 146, 0];
        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                $c = imagecolorat($im, $x, $y);
                $a = ($c >> 24) & 0x7F; $r = ($c >> 16) & 255; $g = ($c >> 8) & 255; $b = $c & 255;
                $mx = max($r, $g, $b); $mn = min($r, $g, $b);
                if ($mx < 90 || $mx - $mn < 60 || $r < $g || $g < $b) { continue; } // not orange: white, navy, grey stay as they are
                $hue = 60 * ($g - $b) / max(1, $mx - $mn);
                if ($hue < 18 || $hue > 52) { continue; }
                imagesetpixel($im, $x, $y, imagecolorallocatealpha($im, (int) round($r * $k[0]), (int) round($g * $k[1]), (int) round($b * $k[2]), $a));
            }
        }
        @mkdir(dirname($out), 0775, true);
        $ok = str_ends_with($out, '.png') ? imagepng($im, $out, 9) : imagewebp($im, $out, 92);
        imagedestroy($im);

        return $ok;
    }
}
