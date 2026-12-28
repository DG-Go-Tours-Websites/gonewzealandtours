<?php

namespace App\Support;

use App\Models\SiteSetting;

/**
 * Adds the share-preview tags (Open Graph, Twitter) and structured data (JSON-LD) to a served page. Runs after the admin edits are applied,
 * so it uses the page's final title and description. Tags the page already has are left alone.
 */
class SeoTags
{
    private const LOGO = '/wp-content/uploads/2025/09/main-logo-68c26050f2003.webp';

    public static function add(string $html, string $path, string $origin): string
    {
        if (! preg_match('~</head>~i', $html)) {
            return $html;
        }
        $html = self::tidyHead($html, $path);
        $title = html_entity_decode(trim(preg_replace('~\s+~', ' ', self::first('~<title>(.*?)</title>~is', $html))), ENT_QUOTES | ENT_HTML5);
        $desc = html_entity_decode(self::first('~<meta[^>]+name=["\']description["\'][^>]+content=["\']([^"\']*)~i', $html), ENT_QUOTES | ENT_HTML5);
        $canonical = self::first('~<link[^>]+rel=["\']canonical["\'][^>]+href=["\']([^"\']*)~i', $html) ?: $origin.'/'.($path === '' ? '' : $path.'/');
        $isPackage = str_starts_with($path, 'package/');
        // Package pages have no photo of their own in the saved markup (the first background image is the menu's), so they share the logo.
        $image = $isPackage ? $origin.self::LOGO : self::image($html, $origin);
        $h1 = html_entity_decode(trim(strip_tags(self::first('~<h1\b[^>]*>(.*?)</h1>~is', $html))), ENT_QUOTES | ENT_HTML5);

        $meta = [
            ['property', 'og:locale', 'en_NZ'], ['property', 'og:type', $path === '' ? 'website' : ($isPackage ? 'product' : 'article')],
            ['property', 'og:site_name', 'Go New Zealand Tours'], ['property', 'og:title', $title], ['property', 'og:description', $desc],
            ['property', 'og:url', $canonical], ['property', 'og:image', $image],
            ['name', 'twitter:card', 'summary_large_image'], ['name', 'twitter:title', $title], ['name', 'twitter:description', $desc], ['name', 'twitter:image', $image],
        ];
        $tags = '';
        foreach ($meta as [$attr, $key, $value]) {
            if ($value === '' || preg_match('~<meta[^>]+'.$attr.'=["\']'.preg_quote($key, '~').'["\']~i', $html)) {
                continue;
            }
            $tags .= '<meta '.$attr.'="'.$key.'" content="'.htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'">';
        }

        $graph = [];
        $same = array_values(array_filter([SiteSetting::get('social_facebook'), SiteSetting::get('social_instagram')]));
        $org = ['@type' => 'TravelAgency', '@id' => $origin.'/#organization', 'name' => 'Go New Zealand Tours', 'url' => $origin.'/', 'logo' => $origin.self::LOGO, 'image' => $image];
        if ($tel = SiteSetting::get('phone')) { $org['telephone'] = $tel; }
        if ($mail = SiteSetting::get('email')) { $org['email'] = $mail; }
        if ($same) { $org['sameAs'] = $same; }
        if ($path === '') {
            $org['description'] = $desc;
            $org['areaServed'] = 'New Zealand';
            $graph[] = $org;
            $graph[] = ['@type' => 'WebSite', '@id' => $origin.'/#website', 'url' => $origin.'/', 'name' => 'Go New Zealand Tours', 'inLanguage' => 'en-NZ', 'publisher' => ['@id' => $origin.'/#organization']];
        } elseif ($isPackage) {
            $graph[] = ['@type' => 'TouristTrip', 'name' => $h1 ?: $title, 'description' => $desc, 'url' => $canonical, 'image' => $image, 'touristType' => 'Travellers visiting New Zealand',
                'provider' => ['@type' => 'TravelAgency', 'name' => 'Go New Zealand Tours', 'url' => $origin.'/']];
            $graph[] = self::breadcrumbs($origin, [['Home', '/'], [$h1 ?: $title, null]], $canonical);
        } else {
            $graph[] = ['@type' => 'WebPage', 'name' => $title, 'description' => $desc, 'url' => $canonical, 'isPartOf' => ['@id' => $origin.'/#website']];
            $graph[] = self::breadcrumbs($origin, [['Home', '/'], [$h1 ?: $title, null]], $canonical);
        }
        $ld = '<script type="application/ld+json">'.json_encode(['@context' => 'https://schema.org', '@graph' => $graph], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP).'</script>';

        return preg_replace('~</head>~i', $tags.$ld.'</head>', $html, 1);
    }

    /**
     * Titles and descriptions the saved pages lack or share. Anything set in the admin (or already on the page) is kept:
     * a title is only changed when it is too long for a search result or identical to another page's, a description only when missing.
     */
    private static function tidyHead(string $html, string $path): string
    {
        $dec = fn (string $s) => html_entity_decode($s, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $enc = fn (string $s) => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $brand = 'GoNewZealandTours';
        $title = $dec(trim(preg_replace('~\s+~', ' ', self::first('~<title>(.*?)</title>~is', $html))));
        $name = trim(preg_replace('~\s*[–-]\s*'.$brand.'$~u', '', $title));
        $name = preg_replace('~\s*[–-]\s*Page \d+$~u', '', $name);
        $seg = explode('/', $path);
        $page = preg_match('~/page/(\d+)$~', '/'.$path, $pm) ? (int) $pm[1] : 1;
        $kind = $seg[0] ?? '';
        $nice = ucwords(str_replace('-', ' ', $seg[1] ?? ''));

        // Titles stay exactly as the live site has them (set nz.tidy_titles to true to give shared names their own title and shorten long ones).
        $tidy = (bool) config('nz.tidy_titles');
        $newTitle = null;
        if (! $tidy) { $newTitle = null; }
        elseif ($kind === 'tour_type') { $newTitle = ($name ?: $nice).' Tour Packages'; }
        elseif ($kind === 'category') { $newTitle = ($name ?: $nice).' Articles and Guides'; }
        elseif ($kind === 'location') { $newTitle = ($name ?: $nice).' Tours and Packages'; }
        elseif (strtolower($name) === 'faq') { $newTitle = 'Frequently Asked Questions'; }
        if ($newTitle !== null && preg_match('~^[^<]*\s'.preg_quote($brand, '~').'$~', $title)) {
            $newTitle .= $page > 1 ? ' – Page '.$page : '';
            $html = preg_replace('~<title>.*?</title>~is', '<title>'.$enc($newTitle.' – '.$brand).'</title>', $html, 1);
            $title = $newTitle.' – '.$brand;
        }
        // Over 60 characters gets cut off in search results; the brand suffix is the first thing to drop (the site name is still in the markup).
        if ($tidy && mb_strlen($title) > 60 && preg_match('~\s[–-]\s'.$brand.'$~u', $title)) {
            $short = trim(preg_replace('~\s[–-]\s'.$brand.'$~u', '', $title));
            if (mb_strlen($short) >= 20) {
                $html = preg_replace('~<title>.*?</title>~is', '<title>'.$enc($short).'</title>', $html, 1);
            }
        }

        if ($tidy && ! preg_match('~<meta[^>]+name=["\']description["\']~i', $html)) {
            $n = $name ?: $nice;
            $desc = match (true) {
                $kind === 'location' => "Discover $n on a self-drive, chauffeur-driven or coach tour of New Zealand. See the Go New Zealand Tours packages that include $n.",
                $kind === 'team' => "Meet $n, part of the Go New Zealand Tours team who plan and look after your New Zealand holiday.",
                $kind === 'tour_type' => "Browse $n tour packages across New Zealand's North and South Islands, planned and supported by Go New Zealand Tours.",
                $kind === 'category' => "$n articles, tips and guides for planning your New Zealand holiday, from Go New Zealand Tours.",
                preg_match('~^\d{4}/~', $path) => 'New Zealand travel articles and tour ideas from Go New Zealand Tours.',
                $path === 'thank-you' => 'Thank you for contacting Go New Zealand Tours. Our team will be in touch shortly about your New Zealand holiday.',
                default => "$n – New Zealand tours, planned and supported by Go New Zealand Tours.",
            };
            if ($page > 1) { $desc = 'Page '.$page.': '.$desc; }
            $html = preg_replace('~</title>~i', '</title><meta name="description" content="'.$enc($desc).'">', $html, 1);
        }

        // Pages that should not be in search results: the thank-you page, dated archives and page 2+ of a list.
        if ($tidy && ($path === 'thank-you' || preg_match('~^\d{4}/\d{2}/\d{2}$~', $path) || $page > 1) && ! preg_match('~content=["\'][^"\']*noindex~i', $html)) {
            $html = preg_replace('~<meta[^>]+name=["\']robots["\'][^>]*>~i', '', $html);
            $html = preg_replace('~</head>~i', '<meta name="robots" content="noindex, follow"></head>', $html, 1);
        }

        return $html;
    }

    private static function breadcrumbs(string $origin, array $items, string $canonical): array
    {
        $list = [];
        foreach ($items as $i => [$name, $url]) {
            $row = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $name];
            if ($url !== null) { $row['item'] = $origin.$url; } elseif ($i === count($items) - 1) { $row['item'] = $canonical; }
            $list[] = $row;
        }

        return ['@type' => 'BreadcrumbList', 'itemListElement' => $list];
    }

    /** The page's hero photo (first background image after the menu) or, failing that, the logo. */
    private static function image(string $html, string $origin): string
    {
        $body = preg_split('~<main\b~i', $html, 2)[1] ?? $html;
        if (preg_match('~data-dce-background-image-url=["\']([^"\']+\.(?:jpe?g|webp))["\']~i', $body, $m)) {
            return $origin.preg_replace('~^https?://[^/]+~', '', $m[1]);
        }

        return $origin.self::LOGO;
    }

    private static function first(string $re, string $s): string
    {
        return preg_match($re, $s, $m) ? $m[1] : '';
    }
}
