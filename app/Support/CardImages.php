<?php

namespace App\Support;

/**
 * Many pictures are 1920px files (up to 900 KB) drawn only a few hundred pixels wide (package cards, destination cards, side photos).
 * When a page is served, pictures that are shown small are swapped for 960px copies kept in public/nz-img/960 (made by `php artisan nz:card-images`);
 * 960px still fills the box on a 2x screen. Which pictures are shown small comes from two places:
 *  - package cards (the "loop-item" slides), found in the page itself;
 *  - resources/mirror-snippets/image-widths.json, written by scripts/compare/measure-images.mjs (how wide Chrome draws each picture on a
 *    desktop and on a phone, per page). Only pictures drawn 700px wide or less are touched; full-width pictures (heroes) never are.
 * Responsive <img> tags whose `sizes` says "100vw" get the width they are really drawn at, so the browser picks a smaller file.
 * A picture without a copy keeps its original. `?nzoff=cardimg` shows the originals.
 */
class CardImages
{
    public const WIDTH = 960;
    public const QUALITY = 78;
    public const MAX_DRAWN = 700;
    public const WIDE = 1440;
    public const WIDE_QUALITY = 75;
    private const UPLOADS = '/wp-content/uploads/';

    /** @var array<string,array>|null */
    private static ?array $widths = null;

    /** @return array{bg:array<string,array{0:int,1:int}>,img:array<string,array{0:int,1:int}>} */
    public static function measured(string $path): array
    {
        self::$widths ??= json_decode((string) @file_get_contents(resource_path('mirror-snippets/image-widths.json')), true) ?: [];

        return self::$widths[$path] ?? ['bg' => [], 'img' => []];
    }

    /** Original picture URLs used as the background of package cards on this page. */
    public static function cardUrls(string $html): array
    {
        $urls = [];
        foreach (array_slice(preg_split('~(?=<div data-elementor-type="loop-item")~', $html) ?: [], 1) as $item) {
            // the card's picture is on the first element of the card
            if (preg_match('~data-dce-background-image-url="('.preg_quote(self::UPLOADS, '~').'[^"]+\.webp)"~', substr($item, 0, 1500), $m)) {
                $urls[$m[1]] = true;
            }
        }

        return array_keys($urls);
    }

    /** Background pictures this page draws small, according to the measurements. */
    public static function smallUrls(string $path): array
    {
        $urls = [];
        foreach (self::measured($path)['bg'] as $url => [$desk, $mob]) {
            $w = max($desk, $mob);
            if ($w > 0 && $w <= self::MAX_DRAWN && str_starts_with($url, self::UPLOADS) && str_ends_with($url, '.webp')) { $urls[] = $url; }
        }

        return $urls;
    }

    /** Large background pictures (hero banners) this page draws wider than a card but never wider than a 1440px screen. */
    public static function wideUrls(string $path): array
    {
        $urls = [];
        foreach (self::measured($path)['bg'] as $url => [$desk, $mob]) {
            $w = max($desk, $mob);
            if ($w > self::MAX_DRAWN && $w <= self::WIDE && str_starts_with($url, self::UPLOADS) && str_ends_with($url, '.webp')) { $urls[] = $url; }
        }

        return $urls;
    }

    public static function variantPath(string $url, int $width = self::WIDTH): string
    {
        return '/nz-img/'.$width.'/'.substr($url, strlen(self::UPLOADS));
    }

    public static function apply(string $html, string $path = ''): string
    {
        static $has = [];
        $map = [];
        foreach (array_unique(array_merge(self::cardUrls($html), self::smallUrls($path))) as $url) {
            $v = self::variantPath($url);
            $has[$v] ??= is_file(public_path(ltrim(rawurldecode($v), '/')));
            if ($has[$v]) { $map[$url] = $v; }
        }
        foreach (self::wideUrls($path) as $url) {
            $v = self::variantPath($url, self::WIDE);
            $has[$v] ??= is_file(public_path(ltrim(rawurldecode($v), '/')));
            if ($has[$v]) { $map[$url] = $v; }
        }
        if ($map) { $html = strtr($html, $map); }

        // <img srcset> that claims to fill the whole width: tell the browser how wide it is really drawn
        // (the browser reports the file it chose, e.g. Queenstown-1536x864.webp, while the tag's src is Queenstown.webp: match on the name without the size)
        $img = [];
        foreach (self::measured($path)['img'] as $u => [$d, $mo]) {
            $b = preg_replace('~-\d+x\d+(\.\w+)$~', '$1', $u);
            $img[$b] = [max($d, $img[$b][0] ?? 0), max($mo, $img[$b][1] ?? 0)];
        }
        if ($img) {
            $html = preg_replace_callback('~<img\b[^>]*\ssrcset="[^"]*"[^>]*>~i', function ($m) use ($img) {
                $tag = $m[0];
                if (! preg_match('~\ssizes="\(max-width:\s*\d+px\)\s*100vw,\s*\d+px"~', $tag) || ! preg_match('~\ssrc="([^"]+)"~', $tag, $s)) { return $tag; }
                $key = preg_replace('~-\d+x\d+(\.\w+)$~', '$1', $s[1]);
                if (! isset($img[$key]) || max($img[$key]) < 1) { return $tag; }
                [$desk, $mob] = $img[$key];
                $mob = $mob ?: $desk; $desk = $desk ?: $mob;
                $sizes = $mob === $desk ? $desk.'px' : '(max-width: 767px) '.$mob.'px, '.$desk.'px';

                return preg_replace('~\ssizes="[^"]*"~', ' sizes="'.$sizes.'"', $tag);
            }, $html) ?? $html;
        }

        return $html;
    }

    /** Make the copy for one picture. Returns the bytes saved, or null when no copy is worth keeping. */
    public static function make(string $url, int $width = self::WIDTH): ?int
    {
        $src = public_path(ltrim(rawurldecode($url), '/'));
        $out = public_path(ltrim(rawurldecode(self::variantPath($url, $width)), '/'));
        if (! is_file($src) || is_file($out)) { return null; }
        [$w, $h] = @getimagesize($src) ?: [0, 0];
        if ($w <= $width * 1.15 || ! ($im = @imagecreatefromwebp($src))) { return null; }
        $small = imagescale($im, $width, -1, IMG_BICUBIC);
        imagedestroy($im);
        if (! $small) { return null; }
        @mkdir(dirname($out), 0775, true);
        imagewebp($small, $out, $width === self::WIDTH ? self::QUALITY : self::WIDE_QUALITY);
        imagedestroy($small);
        $saved = filesize($src) - filesize($out);
        if ($saved < filesize($src) * 0.2) { @unlink($out); return null; } // not worth it

        return $saved;
    }
}
