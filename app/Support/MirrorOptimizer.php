<?php

namespace App\Support;

/**
 * Serve-time clean-up of the saved live pages (resources/mirror), aimed at PageSpeed / Lighthouse. The saved files stay exactly as
 * the live site served them; every change below happens when the page is sent, and none changes how the page looks.
 *
 *  - removes the original owner's tracking scripts (Google tags, Bing, Facebook pixel, click tracker)
 *  - loads the chat widget and reCAPTCHA only after the first interaction (scroll, tap, key press)
 *  - points images that the live pages load from dreamtripsireland.com at local copies (public/nz-assets/dti)
 *  - repairs malformed links such as https://self-drive/
 *  - adds the canonical link and a meta description (taken from the page's own text) when the page has none
 *  - lets the first (hero) section show its background at once and preloads that image
 *  - adds public/nz-fixes/fixes.css and fixes.js (accessibility and layout fixes)
 */
class MirrorOptimizer
{
    /** Scripts that are removed completely. */
    private const TRACKERS = '/gtag\(|googletagmanager\.com|bat\.bing\.com|uetq|fbq\(|connect\.facebook\.net|powerstarsbuilding|clarity\.ms|ct_clicktrue|wp-emoji|wpemojiSettings/i';

    /** Scripts that are loaded after the first interaction. */
    private const DELAYED = '~(widgets\.leadconnectorhq\.com/loader\.js|www\.google\.com/recaptcha/api\.js|/wp-content/plugins/ninja-forms[a-z-]*/)~i';

    private static function off(string $k): bool
    {
        return in_array($k, explode(',', (string) request()->query('nzoff', '')), true);
    }

    public static function optimize(string $html, string $path, string $origin): string
    {
        // 1. images the live site loads from another domain
        $html = str_replace(
            ['http://dreamtripsireland.com/wp-content/uploads/', 'https://dreamtripsireland.com/wp-content/uploads/', 'http:\/\/dreamtripsireland.com\/wp-content\/uploads\/', 'https:\/\/dreamtripsireland.com\/wp-content\/uploads\/'],
            ['/nz-assets/dti/', '/nz-assets/dti/', '\/nz-assets\/dti\/', '\/nz-assets\/dti\/'],
            $html,
        );

        // 1b. an image the live site references but does not have (a 404 there too): a transparent pixel, so the page shows the same and logs no error
        $html = str_replace(['/wp-content/uploads/2025/09/star-icon-689d6aa6da8d4.webp', '\/wp-content\/uploads\/2025\/09\/star-icon-689d6aa6da8d4.webp'], ['/nz-assets/blank.gif', '\/nz-assets\/blank.gif'], $html);
        // 1c. a file name with a non-ASCII character (an em dash) is often mangled when the zip is unpacked on the server:
        // use the plain-ASCII copy of that picture (same name without the dash) when there is one
        $html = preg_replace_callback('~/wp-content/uploads/[^"\'\s)<>\\\\]*(?:[^\x00-\x7F]|%E2%80%94)[^"\'\s)<>\\\\]*~u', function ($m) {
            $plain = preg_replace('~-{2,}~', '-', str_replace('%E2%80%94', '', preg_replace('~[^\x00-\x7F]~u', '', $m[0])));

            return is_file(public_path(ltrim(rawurldecode($plain), '/'))) ? $plain : $m[0];
        }, $html) ?? $html;
        $html = self::lighterImages($html);
        if (! self::off('alt')) { $html = AltText::apply($html); }
        if (! self::off('cardimg')) { $html = CardImages::apply($html, $path); }
        // the cookie banner and UTM scripts only need the page parsed: deferred, they stop blocking the first paint (jQuery, which they use, stays ahead of them)
        $html = preg_replace('~<script\b(?![^>]*\b(?:defer|async)\b)([^>]*\ssrc="[^"]*(?:handl-utm-grabber|cookie-notice/js/front\.min\.js)[^"]*")~i', '<script defer$1', $html) ?? $html;
        // the skip link (#content) needs a focusable target
        $html = preg_replace('~(<(?:main|div)\b(?![^>]*tabindex)[^>]*\sid="content")~i', '$1 tabindex="-1"', $html, 1) ?? $html;

        // 2b. the Cookie Notice plugin (stylesheet, settings, script and banner markup): replaced by public/nz-site (cookie banner + visitor counting)
        $html = preg_replace(['~<link\b[^>]*cookie-notice-front-css[^>]*>~i', '~<script\b[^>]*id=["\']cookie-notice-front-js-before["\'][^>]*>.*?</script>~is', '~<script\b[^>]*cookie-notice/js/front\.min\.js[^>]*></script>~i', '~<div id="cookie-notice".*?<!-- / Cookie Notice plugin -->~is'], '', $html) ?? $html;
        // 2c. the HandL UTM Grabber plugin (its cookie library, settings and script): replaced by the UTM filler in public/nz-site/site.js
        if (! self::off('utm')) {
            $html = preg_replace(['~<script\b[^>]*handl-utm-grabber/js/[^>]*></script>~i', '~<script\b[^>]*id=["\']handl-utm-grabber-js-extra["\'][^>]*>.*?</script>~is'], '', $html) ?? $html;
        }
        // 2a. the same trackers' no-JavaScript fallbacks (a 1x1 picture from facebook.com/tr, googletagmanager.com/ns ...)
        $html = preg_replace('~<noscript>(?:(?!</noscript>).)*?(?:facebook\.com/tr|googletagmanager\.com/ns|bat\.bing\.com|clarity\.ms|powerstarsbuilding\.com)(?:(?!</noscript>).)*?</noscript>~is', '', $html) ?? $html;
        // 2. + 3. trackers out, heavy third-party widgets after the first interaction
        $html = preg_replace_callback('~<script\b([^>]*)>(.*?)</script>~is', function ($m) {
            if (preg_match(self::TRACKERS, $m[1].' '.substr($m[2], 0, 600))) {
                return '';
            }
            if (! self::off('nf') && preg_match(self::DELAYED, $m[1]) && ! str_contains($m[1], 'type="text/template"')) {
                $attrs = preg_replace('~\ssrc=(["\'])~i', ' data-nz-src=$1', $m[1], 1);

                return '<script type="nz/delayed"'.$attrs.'></script>';
            }

            return $m[0];
        }, $html) ?? $html;

        // 3b. plugin libraries that only matter when the page has the matching widget (a page without one never runs them)
        $plain = preg_replace(['~<(script|style)\b.*?</\1>~is', '~<link\b[^>]*>~i'], '', $html) ?? $html; // (a stylesheet link is not a widget on the page)
        foreach (['datatables.min.js' => '~dce-datatable|dataTables~i', 'plyr.polyfilled.min.js' => '~plyr|dce-video|advanced-video~i', 'tippy-bundle.umd.min.js' => '~dce-tooltip|data-tippy|tippy~i', 'popper.min.js' => '~dce-tooltip|data-tippy|tippy~i'] as $lib => $marker) {
            if (! preg_match($marker, $plain)) {
                $html = preg_replace('~<script\b[^>]*'.preg_quote($lib, '~').'[^>]*></script>~i', '', $html) ?? $html;
            }
        }
        // 3b2. the plugin's smooth-scroll / scroll-effects scripts do nothing unless the page settings switch those features on (none of the pages does)
        if (! preg_match('~"(enable_inertiaScroll|enable_scrollEffects|enable_snapScroll)"\s*:\s*"yes"~', $html)) {
            foreach (['/assets/js/scrolling.min.js', 'jquery-scrollify', 'jquery-inertia-scroll', 'jquery.easing'] as $lib) {
                $html = preg_replace('~<script\b[^>]*'.preg_quote($lib, '~').'[^>]*></script>~i', '', $html) ?? $html;
            }
        }

        // 4. malformed links: https://self-drive/ , https:////coach-tours/ ...
        $html = preg_replace('~(href=["\'])https?:/{2,4}([a-z0-9-]+/)~i', '$1/$2', $html) ?? $html;

        // 3c. the hero quiz (Ninja Forms builds it with JavaScript, which now waits for the first interaction): show its first step right away
        $snap = resource_path('mirror-snippets/nf-form-3.html');
        if (is_file($snap) && ! self::off('nf')) {
            $copy = str_replace(['http://dreamtripsireland.com/wp-content/uploads/', 'https://dreamtripsireland.com/wp-content/uploads/'], '/nz-assets/dti/', (string) file_get_contents($snap));
            $html = preg_replace_callback(
                '~(<div id="nf-form-3-cont"[^>]*>)\s*<div class="nf-loading-spinner"></div>\s*(</div>)~',
                fn ($m) => $m[1].$copy.$m[2],
                $html,
                1,
            ) ?? $html;
        }
        // 4b. one stylesheet instead of ~40 (same order, so the same cascade); head scripts deferred
        if (! self::off('css')) { $html = self::bundleCss($html); }
        // (head scripts are NOT deferred: scripts further down the page need jQuery while the page is parsed)

        $html = self::lighterImages($html); // again: the quiz step inserted above brings its own images

        // 5. canonical + meta description
        $head = '';
        if (preg_match('~<link[^>]+rel=["\']canonical["\'][^>]*>~i', $html, $c)) { // the saved canonical was made relative by the copy; it must be absolute
            $html = str_replace($c[0], preg_replace('~href=(["\'])/~', 'href=$1'.rtrim($origin, '/').'/', $c[0]), $html);
        } else {
            $head .= '<link rel="canonical" href="'.e(rtrim($origin, '/').'/'.ltrim($path, '/')).'">';
        }
        if (config('nz.tidy_titles') && ! preg_match('~<meta[^>]+name=["\']description["\']~i', $html)) {
            if ($d = self::description($html)) {
                $head .= '<meta name="description" content="'.e($d).'">';
            }
        }

        // 6. hero: the first section background image after the menus. Show it at once and preload it (Elementor otherwise waits for its script).
        $from = 0;
        foreach (['elementskit-megamenu-panel', '</header>'] as $marker) {
            $p = strripos($html, $marker);
            $from = $p !== false ? max($from, $p) : $from;
        }
        $from = max($from, (int) stripos($html, '<main'));
        if (preg_match('~<div\b[^>]*\sdata-dce-background-image-url="([^"]+)"[^>]*>~i', $html, $hero, PREG_OFFSET_CAPTURE, $from)) {
            $tag = $hero[0][0];
            $newTag = preg_match('~class="([^"]*)"~', $tag, $cm) && ! str_contains($cm[1], 'e-lazyloaded')
                ? str_replace($cm[0], 'class="'.$cm[1].' e-lazyloaded"', $tag) : $tag;
            $html = substr_replace($html, $newTag, $hero[0][1], strlen($tag));
            $url = $hero[1][0];
            $variant = null;
            if (preg_match('~^(/wp-content/uploads/.+/)([^/]+)\.(webp|jpe?g|png)$~i', $url, $u) && ($g = glob(public_path(ltrim($u[1], '/')).$u[2].'-768x*.'.$u[3])) && $g) {
                $variant = $u[1].basename($g[0]); // WordPress's own 768px copy of the same picture
            }
            if ($variant && preg_match('~data-id="([0-9a-f]+)"~', $tag, $idm)) {
                $id = $idm[1];
                $head .= '<link rel="preload" as="image" href="'.e($variant).'" media="(max-width: 767px)" fetchpriority="high">'
                    .'<link rel="preload" as="image" href="'.e($url).'" media="(min-width: 768px)" fetchpriority="high">'
                    .'<style>@media (max-width: 767px){[data-id="'.$id.'"],[data-id="'.$id.'"]>.elementor-motion-effects-container>.elementor-motion-effects-layer{background-image:url("'.e($variant).'")!important}}</style>';
            } else {
                // no phone-sized copy exists: preload on wide screens only (on a phone a large file would compete with the stylesheet)
                $head .= '<link rel="preload" as="image" href="'.e($url).'" media="(min-width: 768px)" fetchpriority="high">';
            }
        }
        // 6b. the two web fonts the hero text uses: available at first paint, so the text does not reflow when they arrive
        foreach (['montserrat-49e242af', 'poppins-93818c37'] as $font) {
            if (is_file(public_path('wp-content/uploads/elementor/google-fonts/fonts/'.$font.'.woff2'))) {
                $head .= '<link rel="preload" href="/wp-content/uploads/elementor/google-fonts/fonts/'.$font.'.woff2" as="font" type="font/woff2" crossorigin>';
            }
        }

        // 6c. the icon font (hero statistics, menu arrows) on wide screens; phones keep their bandwidth for the hero image
        $ek = 'wp-content/plugins/elementskit-lite/modules/elementskit-icon-pack/assets/fonts/elementskit.woff';
        if (is_file(public_path($ek)) && preg_match('~'.preg_quote(basename($ek), '~').'\?([a-z0-9]+)~i', $html.(string) @file_get_contents(public_path('wp-content/plugins/elementskit-lite/modules/elementskit-icon-pack/assets/css/ekiticons.css')), $ekv)) {
            $head .= '<link rel="preload" href="/'.$ek.'?'.$ekv[1].'" as="font" type="font/woff" crossorigin media="(min-width: 768px)">';
        }

        // 7. fixes (css + js) and the interaction loader
        $v = max((int) @filemtime(public_path('nz-fixes/fixes.js')), (int) @filemtime(public_path('nz-fixes/fixes.css')));
        if (! self::off('fx')) { $head .= self::off('crit') ? '<link rel="stylesheet" href="/nz-fixes/fixes.css?v='.$v.'">' : '<style>'.@file_get_contents(public_path('nz-fixes/fixes.css')).'</style>'; }
        $v2 = max((int) @filemtime(public_path('nz-site/site.js')), (int) @filemtime(public_path('nz-site/site.css')));
        $head .= '<link rel="stylesheet" href="/nz-site/site.css?v='.$v2.'">';
        $loader = '<script>'.file_get_contents(public_path('nz-fixes/loader.js')).'</script>'
            .(self::off('fx') ? '' : '<script src="/nz-fixes/fixes.js?v='.$v.'" defer></script>')
            .'<script src="/nz-site/site.js?v='.$v2.'" defer></script>';

        if (request()->query('nzdelay')) {
            $html = preg_replace_callback('~<script\b([^>]*)>(.*?)</script>~is', function ($m) {
                if (preg_match('~type=["\'](application/ld\+json|text/template|importmap|speculationrules)~i', $m[1]) || str_contains($m[1], 'nz-fixes') || str_contains($m[2], 'nz-queue')) {
                    return $m[0];
                }
                if (preg_match('~\ssrc=(["\'])~i', $m[1])) {
                    $attrs = preg_replace('~\ssrc=(["\'])~i', ' data-nz-src=$1', preg_replace('~\stype=["\'][^"\']*["\']~i', '', $m[1]), 1);

                    return '<script type="nz/q"'.$attrs.'></script>';
                }

                return '<script type="nz/q-inline">'.$m[2].'</script>';
            }, $html) ?? $html;
            $queue = '<script>/*nz-queue*/(function(){var d=document,go=false;function load(o){return new Promise(function(res){if(o.type==="nz/q-inline"){var s=d.createElement("script");s.text=o.textContent;o.parentNode.replaceChild(s,o);res();return}var s=d.createElement("script");for(var i=0;i<o.attributes.length;i++){var a=o.attributes[i];if(a.name==="type"||a.name==="data-nz-src")continue;s.setAttribute(a.name,a.value)}s.async=false;s.onload=s.onerror=function(){res()};s.async=false;s.src=o.getAttribute("data-nz-src");o.parentNode.replaceChild(s,o)})}async function run(){if(go)return;go=true;var l=[].slice.call(d.querySelectorAll(\'script[type="nz/q"],script[type="nz/q-inline"],script[type="nz/delayed"]\'));for(var i=0;i<l.length;i++){await load(l[i])}try{d.dispatchEvent(new Event("DOMContentLoaded",{bubbles:true}));window.dispatchEvent(new Event("load"))}catch(e){}}["scroll","pointerdown","keydown","touchstart","mousemove"].forEach(function(e){addEventListener(e,run,{once:true,passive:true})});window.__nzRun=run})();</script>';
            $head .= '';
            $html = preg_replace('~</body>~i', $queue.'</body>', $html, 1) ?? $html;
        }
        if (! self::off('early')) { $head = '<script>'.file_get_contents(public_path('nz-fixes/early.js')).'</script>'.$head; }
        $html = preg_replace_callback('~</head>~i', fn () => $head.'</head>', $html, 1) ?? $html;
        $html = preg_replace('~</body>~i', $loader.'</body>', $html, 1) ?? $html;

        // landmarks and heading order for assistive technology (App\Support\A11y); ?nzoff=a11y shows the page without them
        if (! self::off('a11y')) { $html = A11y::apply($html); }

        // the brand orange, darkened so text on it is readable (App\Support\Brand); ?nzoff=brand shows the original colour
        if (! self::off('brand')) { $html = Brand::apply($html); }

        return $html;
    }

    /**
     * Large PNGs are served as the WebP copy made by `php artisan nz:images` (same picture, a fraction of the size), and small
     * inline-sized images get width/height so the page does not shift while they load.
     */
    private static function lighterImages(string $html): string
    {
        static $has = [];
        $html = preg_replace_callback('~(/(?:wp-content/uploads|nz-assets)/[A-Za-z0-9_./%-]+?)\.png\b~', function ($m) use (&$has) {
            $k = $m[1];
            $has[$k] ??= is_file(public_path(ltrim(rawurldecode($k), '/')).'.webp');

            return $has[$k] ? $k.'.webp' : $m[0];
        }, $html) ?? $html;
        $html = preg_replace_callback('~<img\b(?![^>]*\swidth=)([^>]*?)\ssrc="(/[^"]+\.(?:png|webp|jpe?g|gif))"([^>]*)>~i', function ($m) {
            $file = public_path(ltrim(rawurldecode($m[2]), '/'));
            if (! is_file($file) || ! ($d = @getimagesize($file)) || $d[0] < 1) { return $m[0]; }
            $w = $d[0]; $h = $d[1];
            if (preg_match('~width:\s*(\d+)px~', $m[1].$m[3], $s)) { $h = (int) round($h * $s[1] / $w); $w = (int) $s[1]; }
            // Every other local picture gets its natural size too (the theme sets height:auto), so the page does not jump as it loads.
            // ?nzoff=dim keeps the old behaviour (only small icons) for comparison.
            elseif ($w > 64 && self::off('dim')) { return $m[0]; }

            $tail = preg_match('~\s*/\s*$~', $m[3]) ? ' /' : '';

            return '<img'.$m[1].' src="'.$m[2].'"'.preg_replace('~\s*/\s*$~', '', $m[3]).(str_contains($m[1].$m[3], ' height=') ? '' : ' height="'.$h.'"').' width="'.$w.'"'.$tail.'>';
        }, $html) ?? $html;

        return $html;
    }

    /** A meta description from the page's own text: its Open Graph description, else the first real paragraph. */
    private static function description(string $html): ?string
    {
        if (preg_match('~<meta[^>]+property=["\']og:description["\'][^>]+content=["\']([^"\']{40,})["\']~i', $html, $m)) {
            return self::cleanText($m[1]);
        }
        $body = preg_replace('~<(script|style|noscript|template)\b.*?</\1>~is', '', (string) substr($html, (int) stripos($html, '<main')));
        if (preg_match_all('~<(p|div)[^>]*>([^<]{70,})</\1>~i', $body, $all)) {
            foreach ($all[2] as $t) {
                $t = self::cleanText($t);
                if (mb_strlen($t) >= 70) {
                    return $t;
                }
            }
        }

        return null;
    }
    /** Plain text, whitespace collapsed, at most 155 characters (cut at a word). */
    private static function cleanText(string $t): string
    {
        $t = trim(preg_replace('~\s+~u', ' ', html_entity_decode(strip_tags($t), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');

        return mb_strlen($t) <= 155 ? $t : rtrim(mb_substr($t, 0, mb_strrpos(mb_substr($t, 0, 155), ' ') ?: 155), ' ,;:-').'…';
    }
    /** Combine the page's local stylesheets into one cached file (public/nz-bundles), keeping their order. */
    private static function bundleCss(string $html): string
    {
        $headEnd = (int) stripos($html, '</head>');
        $head = substr($html, 0, $headEnd);
        $tags = [];
        $skip = [];
        $css = '';
        $sig = '';
        if (! preg_match_all('~<link\b[^>]*>~i', $head, $links, PREG_OFFSET_CAPTURE)) {
            return $html;
        }
        foreach ($links[0] as [$tag, $at]) {
            if (! preg_match('~rel=["\']stylesheet["\']~i', $tag) || ! preg_match('~href=["\'](/[^"\']+)["\']~i', $tag, $h)) {
                continue;
            }
            if (preg_match('~media=["\']([^"\']+)["\']~i', $tag, $mm) && ! in_array(strtolower($mm[1]), ['all', 'screen'], true)) {
                continue;
            }
            $rel = strtok($h[1], '?');
            if (str_contains($rel, '/dashicons.min.css')) { // only used by hidden editor templates (Ninja Forms rich text); never shown
                $tags[] = $tag;
                $skip[$tag] = true;

                continue;
            }
            $file = public_path(ltrim(rawurldecode($rel), '/'));
            if (! is_file($file)) {
                continue;
            }
            $dir = dirname($rel);
            $body = (string) file_get_contents($file);
            $body = preg_replace('~/\*.*?\*/~s', '', $body) ?? $body;
            $body = preg_replace_callback('~url\(\s*([\'"]?)([^)\'"]+)\1\s*\)~i', function ($u) use ($dir) {
                $p = $u[2];
                if ($p === '' || $p[0] === '/' || $p[0] === '#' || preg_match('~^(data:|https?:|//)~i', $p)) {
                    return $u[0];
                }
                $parts = [];
                foreach (explode('/', $dir.'/'.$p) as $seg) {
                    if ($seg === '..') {
                        array_pop($parts);
                    } elseif ($seg !== '.' && $seg !== '') {
                        $parts[] = $seg;
                    }
                }

                return 'url('.$u[1].'/'.implode('/', $parts).$u[1].')';
            }, $body) ?? $body;
            $css .= $body."\n";
            $sig .= $rel.filemtime($file);
            $tags[] = $tag;
        }
        foreach ($skip as $tag => $_) {
            $html = str_replace($tag, '', $html);
        }
        $tags = array_values(array_filter($tags, fn ($t) => ! isset($skip[$t])));
        if (count($tags) < 2) {
            return $html;
        }
        $name = 'css-'.substr(md5($sig), 0, 16).'.css';
        $out = public_path('nz-bundles/'.$name);
        if (! is_file($out)) {
            @mkdir(dirname($out), 0777, true);
            file_put_contents($out, $css);
        }
        $first = true;
        foreach ($tags as $tag) {
            $html = preg_replace('~'.preg_quote($tag, '~').'~', $first ? '<link rel="stylesheet" href="/nz-bundles/'.$name.'">' : '', $html, 1) ?? $html;
            $first = false;
        }

        return $html;
    }

    /** Scripts in <head> that block rendering are deferred (they still run in order, before DOMContentLoaded). */
    private static function deferHeadScripts(string $html): string
    {
        $headEnd = (int) stripos($html, '</head>');
        $head = preg_replace_callback('~<script\b([^>]*\ssrc=[^>]*)>~i', function ($m) {
            return preg_match('~\s(async|defer)\b|type=["\']nz/delayed~i', $m[1]) ? $m[0] : '<script defer'.$m[1].'>';
        }, substr($html, 0, $headEnd)) ?? substr($html, 0, $headEnd);

        return $head.substr($html, $headEnd);
    }
}