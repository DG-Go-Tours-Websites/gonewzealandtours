<?php

namespace App\Support;

use App\Models\ContentBlock;
use App\Models\ContentItem;
use App\Models\Faq;
use App\Models\Package;
use App\Models\Page;
use App\Models\QuizOption;
use App\Models\QuizStep;
use App\Models\SiteSetting;
use App\Models\Testimonial;
use Illuminate\Support\Facades\Cache;

/**
 * Serve-time layer that makes admin edits show on the saved copy of the site. Nothing in resources/mirror is edited:
 * each served page gets the current admin values swapped in for the values the live site had when it was imported.
 *  - title / meta description / robots for the page or package being served, and 404 when it is switched off
 *  - text that was edited (package titles, FAQ questions, quiz questions and answers, phone, email, social links) is swapped wherever
 *    that exact text stands on its own in the page (cards, menus, headings), plus the page's own find-and-replace list
 *  - unpublished packages are hidden from every card list
 * Everything is read once and cached until an admin screen saves (forget()).
 */
class ContentOverrides
{
    private const KEY = 'nz.overrides.v2';
    private static ?array $memo = null;

    public static function forget(): void
    {
        Cache::forget(self::KEY);
        Cache::forget('nz.counts');
        self::$memo = null;
        PageCache::flush();
    }

    /** @return array{pairs:array,pages:array,packages:array,hidden:array,images:array,templates:array,settings:array} */
    public static function data(): array
    {
        if (self::$memo !== null) {
            return self::$memo;
        }
        try {
            return self::$memo = Cache::rememberForever(self::KEY, fn () => self::build());
        } catch (\Throwable $e) {
            return self::$memo = ['pairs' => [], 'pages' => [], 'packages' => [], 'hidden' => [], 'images' => [], 'templates' => [], 'settings' => [], 'items' => [], 'blocks' => []];
        }
    }

    private static function build(): array
    {
        $pairs = [];
        $add = function (?string $orig, ?string $new) use (&$pairs) {
            $orig = trim((string) $orig); $new = trim((string) $new);
            if ($orig !== '' && $new !== '' && $orig !== $new) {
                $pairs[$orig] = $new;
            }
        };
        $pages = []; foreach (Page::all() as $p) {
            $pages[$p->path] = $p->only(['title', 'h1', 'seo_title', 'meta_description', 'noindex', 'is_published', 'replacements', 'original']);
            $add($p->original['h1'] ?? null, $p->h1);
        }
        $packages = []; $hidden = []; $images = []; $templates = [];
        foreach (Package::all() as $p) {
            $packages[$p->slug] = $p->only(['title', 'seo_title', 'meta_description', 'noindex', 'is_published', 'replacements', 'original', 'template_slug']);
            $add($p->original['title'] ?? null, $p->title);
            $add($p->original['duration'] ?? null, $p->duration);
            if (! $p->is_published) { $hidden[] = $p->slug; }
            if ($p->image_url && ($p->original['image_url'] ?? null) && $p->image_url !== $p->original['image_url']) { $images[$p->original['image_url']] = $p->image_url; }
            if ($p->template_slug) { $templates[$p->slug] = $p->template_slug; }
        }
        foreach (Faq::all() as $f) { $add($f->original_question, $f->question); }
        foreach (Testimonial::all() as $t) { $add($t->original_name, $t->name); $add($t->original_when, $t->when_text); $add($t->original_quote, $t->quote); }
        foreach (QuizStep::all() as $s) { $add($s->original_question, $s->question); }
        foreach (QuizOption::all() as $o) { $add($o->original_label, $o->label); }

        $settings = [];
        foreach (['phone' => 'orig_phone', 'phone_href' => 'orig_phone_href', 'email' => 'orig_email', 'social_facebook' => 'orig_facebook', 'social_instagram' => 'orig_instagram'] as $k => $o) {
            $settings[$k] = ['orig' => SiteSetting::get($o), 'new' => SiteSetting::get($k)];
        }

        $items = [];
        foreach (ContentItem::orderBy('id')->get() as $ci) {
            $items[$ci->page][] = ['kind' => $ci->kind, 'original' => $ci->original, 'value' => $ci->value];
        }

        $blocks = [];
        foreach (ContentBlock::orderBy('id')->get() as $b) {
            $blocks[$b->page][] = ['op' => $b->op, 'anchor' => $b->anchor, 'html' => (string) $b->html];
        }

        return compact('pairs', 'pages', 'packages', 'hidden', 'images', 'templates', 'settings', 'items', 'blocks');
    }

    /** The saved page a package URL should show: its own, or the template page for packages added in the admin. */
    public static function templateFor(string $slug): ?string
    {
        return self::data()['templates'][$slug] ?? null;
    }

    public static function isUnpublished(string $path): bool
    {
        $d = self::data();
        if (preg_match('~^package/([^/]+)$~', $path, $m)) {
            return isset($d['packages'][$m[1]]) && ! $d['packages'][$m[1]]['is_published'];
        }

        return isset($d['pages'][$path]) && ! $d['pages'][$path]['is_published'];
    }

    public static function apply(string $html, string $path): string
    {
        $d = self::data();
        $row = preg_match('~^package/([^/]+)$~', $path, $m) ? ($d['packages'][$m[1]] ?? null) : ($d['pages'][$path] ?? null);

        // -1. Blocks removed or copied in the content editor (they are found by their original markup, so this goes before any text edit)
        if (! empty($d['blocks'][$path])) {
            foreach ($d['blocks'][$path] as $b) {
                if ($b['op'] === 'add') { $html = str_replace($b['anchor'], $b['anchor'].$b['html'], $html); }
            }
            foreach ($d['blocks'][$path] as $b) {
                if ($b['op'] === 'remove') { $html = str_replace($b['anchor'], '', $html); }
            }
        }
        // 0. Edits made in the content editor: this page first, then the ones for the whole site
        foreach ([$path, '*'] as $scope) {
            if (! empty($d['items'][$scope])) {
                $html = ContentItems::apply($html, $d['items'][$scope]);
            }
        }
        // 1. Site-wide edited text (exact element text), longest first so a long sentence is not cut by a shorter one
        $pairs = $d['pairs'];
        uksort($pairs, fn ($a, $b) => strlen($b) <=> strlen($a));
        foreach ($pairs as $orig => $new) {
            // the same text can stand as typed, as its HTML-escaped form, or as WordPress writes it (&#038; for &)
            $decoded = html_entity_decode((string) $orig, ENT_QUOTES | ENT_HTML5);
            $forms = array_unique([(string) $orig, $decoded, htmlspecialchars($decoded, ENT_NOQUOTES), str_replace('&', '&#038;', $decoded), strtr($decoded, ["\u{2019}" => '&#8217;', "\u{2013}" => '&#8211;', '&' => '&#038;'])]);
            foreach ($forms as $form) {
                $html = preg_replace_callback('~(>\s*)'.preg_quote($form, '~').'(\s*<)~u', fn ($x) => $x[1].self::esc($new).$x[2], $html);
            }
        }
        // 2. Site settings: phone, email, social links
        foreach ($d['settings'] as $key => $s) {
            if (filled($s['orig']) && filled($s['new']) && $s['orig'] !== $s['new']) {
                if ($key === 'phone_href') {
                    $html = str_replace(['tel:'.str_replace(' ', '%20', $s['orig']), 'tel:'.$s['orig']], 'tel:'.str_replace(' ', '%20', $s['new']), $html);
                } else {
                    $html = str_replace($s['orig'], self::esc($s['new']), $html);
                }
            }
        }
        // 3. Package photos
        foreach ($d['images'] as $orig => $new) {
            if (preg_match('~^(.*?)(\.[a-z]+)$~i', $orig, $im)) {
                $html = preg_replace('~(?:https?://[^"\'\s)]*)?'.preg_quote(preg_replace('~^https?://[^/]+~', '', $im[1]), '~').'(?:-\d+x\d+)?'.preg_quote($im[2], '~').'~i', $new, $html);
            }
        }
        // 4. This page's own title / description / robots
        if ($row) {
            $html = self::head($html, $row);
            foreach ($row['replacements'] ?? [] as $r) {
                $find = (string) ($r['find'] ?? '');
                if ($find === '' || ! array_key_exists('replace', $r)) { continue; }
                $rep = self::esc((string) $r['replace']);
                $html = str_replace([$find, htmlspecialchars($find, ENT_QUOTES), htmlspecialchars($find, ENT_NOQUOTES), strtr($find, ["\u{2019}" => '&#8217;', "\u{2018}" => '&#8216;', "\u{2013}" => '&#8211;', "\u{201C}" => '&#8220;', "\u{201D}" => '&#8221;'])], $rep, $html);
            }
        }
        // 5. Unpublished packages disappear from card lists (CSS) and from the phone carousels (script reads the list)
        if ($d['hidden']) {
            $css = implode(',', array_map(fn ($s) => '.e-loop-item:has(a[href*="/package/'.$s.'/"]),.swiper-slide:has(a[href*="/package/'.$s.'/"]),article:has(a[href*="/package/'.$s.'/"])', $d['hidden']));
            $html = preg_replace('~</head>~i', '<style id="nz-hidden">'.$css.'{display:none!important}</style><script>window.nzHidden='.json_encode(array_values($d['hidden'])).';</script></head>', $html, 1);
        }

        return $html;
    }

    private static function esc(string $s): string
    {
        return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false);
    }

    private static function head(string $html, array $row): string
    {
        $orig = $row['original'] ?? [];
        if (filled($row['seo_title']) && $row['seo_title'] !== ($orig['seo_title'] ?? null)) {
            $t = self::esc($row['seo_title']);
            $html = preg_replace('~<title>.*?</title>~is', '<title>'.$t.'</title>', $html, 1);
            $html = preg_replace('~(<meta[^>]+(?:property|name)=["\'](?:og:title|twitter:title)["\'][^>]+content=")[^"]*~i', '${1}'.addcslashes($t, '\\$'), $html);
        }
        if (filled($row['meta_description']) && $row['meta_description'] !== ($orig['meta_description'] ?? null)) {
            $d = self::esc($row['meta_description']);
            $set = false;
            $html = preg_replace_callback('~(<meta[^>]+(?:property|name)=["\'](?:description|og:description|twitter:description)["\'][^>]+content=")[^"]*~i', function ($x) use ($d, &$set) { if (stripos($x[0], 'og:') === false && stripos($x[0], 'twitter:') === false) { $set = true; } return $x[1].$d; }, $html);
            if (! $set) {
                $html = preg_replace('~</head>~i', '<meta name="description" content="'.$d.'"></head>', $html, 1);
            }
        }
        if (! empty($row['noindex'])) {
            $html = preg_replace('~<meta[^>]+name=["\']robots["\'][^>]*>~i', '', $html);
            $html = preg_replace('~</head>~i', '<meta name="robots" content="noindex, nofollow"></head>', $html, 1);
        }

        return $html;
    }
}
