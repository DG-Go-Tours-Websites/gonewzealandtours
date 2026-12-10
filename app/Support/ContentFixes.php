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
        if ($phone !== self::MAIN_PHONE) { $html = preg_replace('~(<a\b[^>]*href=")tel:18006865645("[^>]*>.*?<span class="elementor-icon-list-text">)[^<]*(</span>)~s', '${1}tel:'.str_replace(' ', '%20', $phoneHref).'${2}'.htmlspecialchars($phone).'${3}', $html); }

        // The privacy policy's contact line was auto-linked into a broken address ("http://marketing@https://...")
        $html = preg_replace('~<a\b[^>]*href="https?://marketing@https?://[^"]*"[^>]*>marketing@https?://[^<]*</a>~i', '<a href="mailto:'.htmlspecialchars($email).'">'.htmlspecialchars($email).'</a>', $html);

        // 2. Banner claims and review count
        foreach (['stat_locations' => ['~>\s*\d+(\s+New Zealand Locations\s*<)~i', 'locations'], 'stat_tours' => ['~>\s*\d+(\s+Private Tours\s*<)~i', 'tours'], 'stat_guides' => ['~>\s*\d+(\s+Professional Guides\s*<)~i', 'guides']] as $key => [$re, $auto]) {
            $n = (int) SiteSetting::get($key); // empty = keep the live site's figure
            if ($n > 0) { $html = preg_replace($re, '>'.$n.'${1}', $html); }
        }
        if (($g = (int) SiteSetting::get('google_review_count')) > 0) {
            $html = preg_replace('~(Excellent\s*[\x{2022}\x{00B7}]\s*)\d+\+?(\s*reviews)~u', '${1}'.$g.'+${2}', $html);
        }

        // 3. Heading outline: menus and footer are not part of the page's outline
        // (package pages have no <main>; their body starts at the single-post template)
        $mainAt = stripos($html, '<main');
        if ($mainAt === false) {
            $mainAt = stripos($html, 'data-elementor-type="single-post"');
        }
        if ($mainAt === false) {
            $mainAt = stripos($html, 'data-elementor-type="wp-page"');
        }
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

            // Every page needs one h1: where the page has none, its first visible heading becomes it (same classes, so the look is unchanged)
            if (! preg_match('~<h1\b(?![^>]*role="presentation")~i', $html)) {
                $at = strlen($before.$strip($header));
                $body = substr($html, $at);
                $done = false;
                // (the review badge above some landing pages' title is not the page's heading)
                $body = preg_replace_callback('~<h2\b((?:(?!role=)[^>])*)>(.*?)</h2>~is', function ($m) use (&$done) {
                    if ($done || preg_match('~Reviews on Google~i', $m[2])) {
                        return $m[0];
                    }
                    $done = true;

                    return '<h1'.$m[1].'>'.$m[2].'</h1>';
                }, $body);
                $html = substr($html, 0, $at).$body;
            }
        }
        // The "% off" pills keep white text, so their orange is the header navy (white on it is about 12:1; on the brand orange it is only 2.4:1)
        $html = preg_replace('~(\{background-color:)var\(\s*--e-global-color-secondary\s*\)(;padding:7px 10px 7px 10px;border-radius:50px)~', '${1}var( --e-global-color-primary )${2}', $html);
        // The small Google-blue link text (3.6:1)
        $html = preg_replace('~(font-size:12px;font-weight:400;color:)#4285F4;~i', '${1}#1558b0;', $html);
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
        // Footer address: the saved page carries another office's address. Show the one set in Settings; without one, hide the block.
        $address = trim((string) SiteSetting::get('address'));
        if ($address !== '' && str_contains($html, 'Kilroys House')) {
            if ($address !== '') {
                $html = preg_replace('~(<h6\b[^>]*>)\s*Kilroys House,.*?(</h6>)~s', '$1'.nl2br(htmlspecialchars($address)).'$2', $html);
                $html = preg_replace('~(elementor-element-132c1d8\b.*?<i aria-hidden="true" class="icon )icon-envelope1(")~s', '$1icon-map-marker1$2', $html, 1);
            } else {
                $html = preg_replace('~(<h6\b[^>]*>)\s*Kilroys House,.*?(</h6>)~s', '$1$2', $html);
                $html = preg_replace('~</head>~i', '<style>.elementor-element-132c1d8{display:none!important}</style></head>', $html, 1);
            }
        }

        // A list item linked to "http://Flexible%20Daily%20Schedule%20" (a typed label, not an address): plain text instead of a dead link
        $html = preg_replace('~<a\b[^>]*href="https?://[^"/.]*%20[^"]*"[^>]*>(.*?)</a>~is', '${1}', $html);

        // WordPress leftovers in <head> that point crawlers at an API and editor that do not exist here
        $html = preg_replace('~<link\b[^>]*(?:wp-json|xmlrpc\.php|rel=[\'"]shortlink[\'"]|api\.w\.org|oembed)[^>]*>\s*~i', '', $html);
        $html = preg_replace('~<link\b[^>]*rel=["\']dns-prefetch["\'][^>]*s\.w\.org[^>]*>\s*~i', '', $html);

        // "Our Partners" carousel: the sister brands' logos carry their file names as alt text
        $partners = ['Go-Irish-Tours-Logo-min-1-1-1-2-1.png' => 'Go Irish Tours', 'Go-Irish-Tours-Logo-min-1-1-1-2-2-1.png' => 'Stag It', 'Go-Irish-Tours-Logo-min-1-1-1-2-3-1.png' => 'Hen It',
            'Go-Irish-Tours-Logo-min-1-1-1-2-3.png' => 'Go Scottish Tours', 'Layer_1-3.png' => 'Go Asian Tours', 'logo.png' => 'Go Iceland Tours'];
        $html = preg_replace_callback('~(<img\b[^>]*\bsrc="[^"]*/)([^"/]+)("[^>]*\balt=")[^"]*"~i', fn ($m) => (isset($partners[$m[2]]) && str_contains($m[1], "/2025/09/")) ? $m[1].$m[2].$m[3].$partners[$m[2]].'"' : $m[0], $html);

        // Footer year follows the calendar
        $html = preg_replace('~(&copy;|©)\s*20\d\d(\s+GO New Zealand Tours)~i', '$1 '.date('Y').'$2', $html);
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
