<?php

namespace App\Support;

/**
 * Package-card pictures are 1920px (up to 900 KB) files shown about 400px wide. When a page is served, the pictures of its
 * package cards (the "loop-item" slides) are swapped for 960px copies kept in public/nz-img/960 (made by `php artisan nz:card-images`).
 * 960px still fills a card on a 2x screen. Full-width pictures (heroes, galleries) are never touched. A picture without a
 * copy keeps its original. `?nzoff=cardimg` shows the originals.
 */
class CardImages
{
    public const WIDTH = 960;
    public const QUALITY = 78;
    private const UPLOADS = '/wp-content/uploads/';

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

    public static function variantPath(string $url): string
    {
        return '/nz-img/'.self::WIDTH.'/'.substr($url, strlen(self::UPLOADS));
    }

    public static function apply(string $html): string
    {
        static $has = [];
        $map = [];
        foreach (self::cardUrls($html) as $url) {
            $v = self::variantPath($url);
            $has[$v] ??= is_file(public_path(ltrim(rawurldecode($v), '/')));
            if ($has[$v]) { $map[$url] = $v; }
        }

        return $map ? strtr($html, $map) : $html;
    }

    /** Make the copy for one picture. Returns the bytes saved, or null when no copy is worth keeping. */
    public static function make(string $url): ?int
    {
        $src = public_path(ltrim(rawurldecode($url), '/'));
        $out = public_path(ltrim(rawurldecode(self::variantPath($url)), '/'));
        if (! is_file($src) || is_file($out)) { return null; }
        [$w, $h] = @getimagesize($src) ?: [0, 0];
        if ($w <= self::WIDTH * 1.15 || ! ($im = @imagecreatefromwebp($src))) { return null; }
        $small = imagescale($im, self::WIDTH, -1, IMG_BICUBIC);
        imagedestroy($im);
        if (! $small) { return null; }
        @mkdir(dirname($out), 0775, true);
        imagewebp($small, $out, self::QUALITY);
        imagedestroy($small);
        $saved = filesize($src) - filesize($out);
        if ($saved < filesize($src) * 0.2) { @unlink($out); return null; } // not worth it

        return $saved;
    }
}
