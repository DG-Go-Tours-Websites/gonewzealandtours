<?php

namespace App\Support;

/**
 * Serve-time accessibility fixes for the saved pages (landmarks; heading order is done in public/nz-site/site.js because it depends on which headings are visible). Nothing changes visually.
 * ?nzoff=a11y shows the page without them.
 */
class A11y
{
    public static function apply(string $html): string
    {
        $html = self::mainLandmark($html);
        $html = self::uniqueLandmarks($html);
        $html = self::galleryLabels($html);

        return $html;
    }

    /** Pages built without a <main> get role="main" on their first content template (after the header, if there is one). */
    private static function mainLandmark(string $html): string
    {
        if (preg_match('/<main[\s>]/i', $html) || preg_match('/role=["\']main["\']/i', $html)) {
            return $html;
        }
        $from = 0;
        if (preg_match('/<\/header>/i', $html, $m, PREG_OFFSET_CAPTURE)) {
            $from = $m[0][1];
        }
        if (preg_match('/<div\b(?=[^>]*data-elementor-type="(?:wp-page|wp-post|single-post|single-page)")/i', $html, $m, PREG_OFFSET_CAPTURE, $from)) {
            $pos = $m[0][1] + 4;

            // the skip link at the top of the page points at #content
            $add = ' role="main"'.(preg_match('/id="content"/', $html) ? '' : ' id="content" tabindex="-1"');

            return substr($html, 0, $pos).$add.substr($html, $pos);
        }

        return $html;
    }

    /** Carousels and forms are landmarks: give each a different name when a page has several. */
    private static function uniqueLandmarks(string $html): string
    {
        $n = 0;
        $html = preg_replace_callback('/<div class="e-n-carousel swiper" role="region" aria-roledescription="carousel" aria-label="Carousel"/', function ($m) use (&$n) {
            $n++;

            return str_replace('aria-label="Carousel"', 'aria-label="Carousel '.$n.'"', $m[0]);
        }, $html);

        $html = self::uniqueNavs($html);

        return preg_replace_callback('/<div id="nf-form-(\d+)-cont"([^>]*?) aria-labelledby="nf-form-title-\d+"([^>]*)>/', function ($m) {
            return '<div id="nf-form-'.$m[1].'-cont"'.$m[2].' aria-label="Enquiry form '.$m[1].'"'.$m[3].'>';
        }, $html);
    }

    /** Several menus with the same name (the footer and each pop-up repeat "Menu"): number them. */
    private static function uniqueNavs(string $html): string
    {
        $names = [];
        preg_match_all('/<nav\b[^>]*?aria-label="([^"]*)"/i', $html, $m);
        foreach ($m[1] as $name) {
            $names[$name] = ($names[$name] ?? 0) + 1;
        }
        $seen = [];

        return preg_replace_callback('/(<nav\b[^>]*?aria-label=")([^"]*)(")/i', function ($x) use ($names, &$seen) {
            if (($names[$x[2]] ?? 0) < 2) {
                return $x[0];
            }
            $seen[$x[2]] = ($seen[$x[2]] ?? 0) + 1;

            return $x[1].$x[2].' '.$seen[$x[2]].$x[3];
        }, $html);
    }

    /** Gallery photos are shown as background images in a role="img" box with an empty label: use the title the link already has. */
    private static function galleryLabels(string $html): string
    {
        return preg_replace_callback('/(<a\b[^>]*data-elementor-lightbox-title="([^"]*)"[^>]*>\s*<div class="e-gallery-image[^>]*?) aria-label=""/i', function ($m) {
            return $m[1].' aria-label="'.($m[2] !== '' ? $m[2] : 'Photo').'"';
        }, $html);
    }
}
