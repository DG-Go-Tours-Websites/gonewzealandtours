<?php

namespace App\Support;

use App\Models\Package;
use App\Models\Page;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\Cache;

/**
 * Fixes for things the live site gets wrong, applied when a page is served (resources/mirror is never edited):
 *  - the footer contact details (an email whose text and link differ, and a second phone number that belongs to another brand)
 *  - the three claims in the banner (locations / tours / guides) and the Google review count, which come from Site settings
 *    (empty = counted from this site's own data: published packages, location pages, team pages)
 *  - headings in the menus and footer are marked as presentation, so the page's heading outline starts at its h1
 */
class ContentFixes
{
    public const MAIN_PHONE = '+1 866-217-7339';
    public const MAIN_EMAIL = 'marketing@gonewzealandtours.com';

    public static function apply(string $html): string
    {
        $phone = SiteSetting::get('phone') ?: self::MAIN_PHONE;
        $phoneHref = SiteSetting::get('phone_href') ?: $phone;
        $email = SiteSetting::get('email') ?: self::MAIN_EMAIL;

        // 1. Footer contacts: one email, one phone number (the main ones)
        $html = str_replace(['mailto:info@goirishtours.com', 'info@newzealandtours.com'], ['mailto:'.$email, htmlspecialchars($email)], $html);
        $html = preg_replace('~(<a\b[^>]*href=")tel:18006865645("[^>]*>.*?<span class="elementor-icon-list-text">)[^<]*(</span>)~s', '${1}tel:'.str_replace(' ', '%20', $phoneHref).'${2}'.htmlspecialchars($phone).'${3}', $html);

        // 2. Banner claims and review count
        $c = self::counts();
        foreach (['stat_locations' => ['~>\s*\d+(\s+New Zealand Locations\s*<)~i', 'locations'], 'stat_tours' => ['~>\s*\d+(\s+Private Tours\s*<)~i', 'tours'], 'stat_guides' => ['~>\s*\d+(\s+Professional Guides\s*<)~i', 'guides']] as $key => [$re, $auto]) {
            $n = (int) (SiteSetting::get($key) ?: $c[$auto]);
            if ($n > 0) { $html = preg_replace($re, '>'.$n.'${1}', $html); }
        }
        if (($g = (int) SiteSetting::get('google_review_count')) > 0) {
            $html = preg_replace('~(Excellent\s*[\x{2022}\x{00B7}]\s*)\d+\+?(\s*reviews)~u', '${1}'.$g.'+${2}', $html);
        }

        // 3. Heading outline: menus and footer are not part of the page's outline
        $mainAt = stripos($html, '<main');
        $footAt = stripos($html, 'data-elementor-type="footer"');
        $headAt = stripos($html, 'data-elementor-type="header"');
        if ($mainAt !== false) {
            $strip = fn (string $s) => preg_replace_callback('~<(h[1-6])\b([^>]*)>~i', fn ($m) => stripos($m[2], 'role=') === false ? '<'.$m[1].preg_replace('~\s+aria-level="\d"~', '', $m[2]).' role="presentation">' : $m[0], $s);
            $start = $headAt !== false && $headAt < $mainAt ? $headAt : 0;
            $before = substr($html, 0, $start); $header = substr($html, $start, $mainAt - $start); $rest = substr($html, $mainAt);
            if ($footAt !== false && $footAt > $mainAt) {
                $off = $footAt - $mainAt; $rest = substr($rest, 0, $off).$strip(substr($rest, $off));
            }
            $html = $before.$strip($header).$rest;
        }
        // Buttons that put white text on the brand orange (2.4:1): use a deeper orange (5:1). Done in the page's own CSS rules, so no script has to run.
        $html = preg_replace_callback('~\.elementor-button\{[^}]*\}~', function ($m) {
            $rule = $m[0];
            if (! preg_match('~(?<![-\w])color:\s*(?:var\(\s*--e-global-color-dd0a96b\s*\)|#fff(?:fff)?)\s*[;}]~i', $rule)) {
                return $rule;
            }

            return preg_replace('~background-color:\s*(?:var\(\s*--e-global-color-(?:secondary|accent)\s*\)|#ea9216)~i', 'background-color:#b45309', $rule);
        }, $html);
        // The "% off" pills (white on orange) and the small Google-blue link text (3.6:1)
        $html = preg_replace('~(\{background-color:)var\(\s*--e-global-color-secondary\s*\)(;padding:7px 10px 7px 10px;border-radius:50px)~', '${1}#b45309${2}', $html);
        $html = preg_replace('~(font-size:12px;font-weight:400;color:)#4285F4;~i', '${1}#1558b0;', $html);
        // Selected tabs (white on orange)
        $html = preg_replace_callback('~[^{}]*e-n-tab-title\[aria-selected="true"\][^{}]*\{[^}]*\}~', fn ($m) => preg_replace('~background:\s*var\(\s*--e-global-color-(?:accent|secondary)\s*\)~', 'background:#b45309', $m[0]), $html);
        // The theme's "Skip to content" link needs somewhere to go; package pages have no <main id="content">
        if (str_contains($html, 'href="#content"') && ! str_contains($html, 'id="content"')) {
            // the page body (single-post on package pages, wp-page elsewhere), not the menu templates
            $html = preg_replace('~<div (?=data-elementor-type="(?:single-post|wp-page)")~', '<div id="content" tabindex="-1" ', $html, 1);
        }
        // Images: the logo gets a name; images with no alt attribute (the survey icons) are decorative
        $html = preg_replace('~(<img\b[^>]*main-logo[^>]*?\balt=\\\\?")(\\\\?")~i', '${1}Go New Zealand Tours${2}', $html);
        // plain markup: <img ...>; inside the page's JSON the quotes are escaped: <img ...\">
        $html = preg_replace('~<img\b(?![^>]*\balt=)([^>\\\\]*?)\s*/?>~i', '<img$1 alt="">', $html);
        $html = preg_replace('~<img\b(?![^>]*\balt=)([^>]*?\\\\")\s*/?>~i', '<img$1 alt=\\"\\">', $html);
        // Package cards repeat "Package Inclusions:" as a level-2 heading; it is a sub-heading of each card
        $html = preg_replace('~<h2\b([^>]*)>(\s*(?:<[^>]+>\s*)*Package Inclusions:)~i', '<h2$1 aria-level="4">$2', $html);

        return $html;
    }

    /** @return array{locations:int,tours:int,guides:int} */
    public static function counts(): array
    {
        try {
            return Cache::rememberForever('nz.counts', fn () => [
                'locations' => Page::where('kind', 'location')->where('is_published', true)->count(),
                'tours' => Package::where('is_published', true)->count(),
                'guides' => Page::where('kind', 'team')->where('is_published', true)->count(),
            ]);
        } catch (\Throwable) {
            return ['locations' => 0, 'tours' => 0, 'guides' => 0];
        }
    }
}
