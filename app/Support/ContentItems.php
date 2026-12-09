<?php

namespace App\Support;

/**
 * Finds every piece of editable content on a served page, and puts edited values back.
 *
 * An "item" is one of:
 *   text  - the words of one element (a heading, paragraph, button, menu entry...). Plain text, or text with simple formatting (strong, em, br...).
 *   href  - the address of a link
 *   src   - the file of an image (swapped for another file)
 *   alt   - the description of an image (kind 'alt', keyed by the image file)
 * Items are identified by what they were on the page when it was saved (their "original"), not by a position, so they keep working
 * if the page is served from another address. An edit replaces every place on the page where that exact original stands.
 */
class ContentItems
{
    /** Elements whose insides are never content. */
    private const OPAQUE = ['script', 'style', 'svg', 'noscript', 'template', 'textarea', 'select', 'iframe', 'canvas', 'head', 'math', 'object'];
    private const VOID = ['area', 'base', 'br', 'col', 'embed', 'hr', 'img', 'input', 'link', 'meta', 'param', 'source', 'track', 'wbr'];
    /** Formatting that may sit inside an editable text without attributes. */
    public const SIMPLE = ['strong', 'b', 'em', 'i', 'u', 'br', 'small', 'sup', 'sub'];

    /**
     * @return array<int,array{kind:string,original:string,tag:string,section:string,count:int,rich:bool,alt?:string}>
     */
    public static function analyze(string $html): array
    {
        $re = '~<!--.*?-->'
            .'|<(script|style|svg|noscript|template|textarea|select|iframe|canvas|head|math|object)\b(?>[^>"\']+|"[^"]*"|\'[^\']*\')*+>.*?</\1\s*>'
            .'|<(/?)([a-z][a-z0-9:-]*)((?>[^>"\']+|"[^"]*"|\'[^\']*\')*+)>~is';
        if (! preg_match_all($re, $html, $m, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
            return ['items' => [], 'blocks' => []];
        }

        // Tree of elements; text sits between tags.
        $root = ['t' => '#root', 'a' => '', 'c' => [], 'is' => 0, 'ie' => strlen($html)];
        $stack = [&$root];
        $pos = 0;
        $imgs = []; $links = [];
        $secStarts = [];
        $addText = function (int $from, int $to) use (&$stack, $html) {
            if ($to > $from) {
                $top = &$stack[count($stack) - 1];
                $top['c'][] = ['x' => 1, 's' => $from, 'e' => $to];
            }
        };

        foreach ($m as $tok) {
            $full = $tok[0][0]; $off = $tok[0][1];
            $addText($pos, $off);
            $pos = $off + strlen($full);
            if (str_starts_with($full, '<!--')) {
                continue;
            }
            if (! empty($tok[1][0])) { // opaque block: counts as an element that is not editable text
                $top = &$stack[count($stack) - 1];
                $top['c'][] = ['t' => strtolower($tok[1][0]), 'a' => '', 'c' => [], 'o' => 1, 'is' => $off, 'ie' => $pos];
                continue;
            }
            $closing = ($tok[2][0] ?? '') === '/'; $tag = strtolower($tok[3][0] ?? ''); $attrs = $tok[4][0] ?? '';
            if ($closing) {
                for ($i = count($stack) - 1; $i > 0; $i--) {
                    if ($stack[$i]['t'] === $tag) {
                        $stack[$i]['ie'] = $off;
                        $done = array_splice($stack, $i);
                        unset($done);
                        break;
                    }
                }
                continue;
            }
            if (preg_match('~data-elementor-type="(header|footer|single-post|wp-page)"~', $attrs, $sm)) { $secStarts[$off] = in_array($sm[1], ['single-post', 'wp-page'], true) ? 'main' : $sm[1]; }
            if ($tag === 'main') { $secStarts[$off] = 'main'; }
            if ($tag === 'a' && preg_match('~\bhref="([^"]*)"~i', $attrs, $hm)) { $links[] = [$hm[1], $off]; }
            if ($tag === 'img') {
                $src = preg_match('~\bsrc="([^"]*)"~i', $attrs, $sm2) ? $sm2[1] : '';
                $alt = preg_match('~\balt="([^"]*)"~i', $attrs, $am) ? $am[1] : '';
                if ($src !== '') { $imgs[] = [$src, $alt, $off]; }
            }
            $node = ['t' => $tag, 'a' => $attrs, 'c' => [], 'is' => $pos, 'ie' => $pos, 'os' => $off];
            $top = &$stack[count($stack) - 1];
            $top['c'][] = $node;
            if (in_array($tag, self::VOID, true) || str_ends_with(rtrim($attrs), '/')) {
                continue;
            }
            $idx = count($top['c']) - 1;
            $stack[] = &$top['c'][$idx];
        }
        $addText($pos, strlen($html));
        ksort($secStarts);

        $items = [];
        $section = function (int $off) use ($secStarts): string {
            $cur = 'main';
            foreach ($secStarts as $o => $s) {
                if ($o > $off) { break; }
                $cur = $s;
            }

            return $cur;
        };
        $collect = function (array $node) use (&$collect, &$items, $html, $section) {
            foreach ($node['c'] as $ch) {
                if (isset($ch['x'])) {
                    // a text sitting directly in an element that also holds other elements
                    $raw = substr($html, $ch['s'], $ch['e'] - $ch['s']);
                    if (self::meaningful($raw)) {
                        self::add($items, 'text', trim($raw), $node['t'], $section($ch['s']), false);
                    }
                    continue;
                }
                if (! empty($ch['o'])) { continue; }
                if (self::pure($ch)) {
                    $inner = substr($html, $ch['is'], $ch['ie'] - $ch['is']);
                    if (self::meaningful($inner)) {
                        self::add($items, 'text', trim($inner), $ch['t'], $section($ch['is']), (bool) preg_match('~<~', $inner));
                    }
                    continue;
                }
                $collect($ch);
            }
        };
        $collect($root);

        foreach ($links as [$href, $off]) {
            if ($href === '' || $href[0] === '#' || preg_match('~^(javascript:|mailto:|tel:)~i', $href)) { continue; }
            self::add($items, 'href', $href, 'a', $section($off), false);
        }
        foreach ($imgs as [$src, $alt, $off]) {
            if (str_starts_with($src, 'data:')) { continue; }
            self::add($items, 'src', $src, 'img', $section($off), false, ['alt' => $alt]);
        }

        // Repeated blocks: sibling elements that share a layout (FAQ entries, testimonial slides, package cards, gallery items...)
        $blocks = [];
        $seen = [];
        $state = '~^(?:swiper-slide-(?:active|next|prev|visible|duplicate.*)|e-active|is-active|active|elementor-active|elementor-motion-effects.*)$~';
        $find = function (array $node) use (&$find, &$blocks, &$seen, $html, $section, $state) {
            $groups = [];
            foreach ($node['c'] as $ch) {
                if (isset($ch['x']) || ! empty($ch['o']) || ! isset($ch['os'])) { continue; }
                $cls = preg_match('~\bclass="([^"]*)"~', $ch['a'], $cm) ? preg_split('~\s+~', trim($cm[1])) : [];
                $cls = array_filter($cls, fn ($c) => $c !== '' && ! preg_match($state, $c) && ! preg_match('~\d~', $c));
                sort($cls);
                $groups[$ch['t'].'|'.implode(' ', $cls).'|'.self::skeleton($ch)][] = $ch;
            }
            foreach ($groups as $sig => $list) {
                if (count($list) < 2) { continue; }
                foreach ($list as $i => $ch) {
                    $end = strpos($html, '>', $ch['ie']);
                    if ($end === false) { continue; }
                    $outer = substr($html, $ch['os'], $end + 1 - $ch['os']);
                    $len = strlen($outer);
                    if ($len < 350 || $len > 30000) { continue; }
                    if ($section($ch['os']) !== 'main') { continue; }
                    $text = '';
                    if (preg_match('~>\s*([^<>]*[\p{L}\p{N}][^<>]{1,200})\s*<~u', $outer, $tm)) { $text = trim(html_entity_decode($tm[1], ENT_QUOTES | ENT_HTML5)); }
                    if ($text === '') { continue; }
                    $h = md5($outer);
                    if (isset($seen[$h])) { $blocks[$seen[$h]]['count']++; continue; }
                    $seen[$h] = count($blocks);
                    $label = preg_match('~\bclass="([^"]*)"~', $ch['a'], $cm2) ? preg_replace('~[-_]+~', ' ', preg_split('~\s+~', trim($cm2[1]))[0]) : $ch['t'];
                    $blocks[] = ['hash' => $h, 'outer' => $outer, 'preview' => mb_substr($text, 0, 90), 'group' => substr(md5($sig), 0, 8), 'label' => $label, 'n' => count($list), 'at' => $i + 1, 'section' => $section($ch['os']), 'count' => 1, 'tag' => $ch['t']];
                }
            }
            foreach ($node['c'] as $ch) {
                if (! isset($ch['x']) && empty($ch['o'])) { $find($ch); }
            }
        };
        $find($root);

        return ['items' => array_values($items), 'blocks' => array_slice($blocks, 0, 400)];
    }

    /** @return array<int,array> */
    public static function extract(string $html): array
    {
        return self::analyze($html)['items'];
    }

    /** The tags inside an element, in order: what makes two blocks the same kind of block whatever their words. */
    private static function skeleton(array $n): string
    {
        $out = '';
        foreach ($n['c'] as $c) {
            if (isset($c['x'])) { continue; }
            $out .= '('.$c['t'].self::skeleton($c).')';
        }

        return $out;
    }

    /** An element whose children are only text or attribute-free simple formatting. */
    private static function pure(array $n): bool
    {
        if (! empty($n['o'])) { return false; }
        foreach ($n['c'] as $c) {
            if (isset($c['x'])) { continue; }
            if (! empty($c['o']) || ! in_array($c['t'], self::SIMPLE, true) || trim($c['a']) !== '' && trim($c['a']) !== '/' || ! self::pure($c)) {
                return false;
            }
        }

        return true;
    }

    private static function meaningful(string $raw): bool
    {
        $t = trim(html_entity_decode(strip_tags($raw), ENT_QUOTES | ENT_HTML5));
        $t = preg_replace('~[\x{00A0}\s]+~u', ' ', $t);

        return mb_strlen($t) >= 2 && preg_match('~[\p{L}\p{N}]~u', $t) === 1;
    }

    private static function add(array &$items, string $kind, string $original, string $tag, string $section, bool $rich, array $extra = []): void
    {
        $key = $kind."\0".$original;
        if (isset($items[$key])) {
            $items[$key]['count']++;
            if ($section !== 'main' && $items[$key]['section'] === 'main') { $items[$key]['section'] = $section; }

            return;
        }
        $items[$key] = ['kind' => $kind, 'original' => $original, 'tag' => $tag, 'section' => $section, 'count' => 1, 'rich' => $rich] + $extra;
    }

    // ---- applying edits ----

    /** Value for a stored item, made safe for the page. */
    public static function clean(string $kind, string $value, bool $rich): string
    {
        $value = trim(str_replace("\r", '', $value));
        if ($kind === 'text') {
            if ($rich) {
                $value = strip_tags($value, '<'.implode('><', self::SIMPLE).'>');
                $value = preg_replace('~<(strong|b|em|i|u|br|small|sup|sub)\b[^>]*?(/?)>~i', '<$1$2>', $value);
                $value = preg_replace('~<br/>~i', '<br>', $value);
                $value = preg_replace('~&(?!(?:[a-z]+|#\d+|#x[0-9a-f]+);)~i', '&amp;', $value);

                return $value;
            }

            return htmlspecialchars(strip_tags($value), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false);
        }
        $value = strip_tags($value);
        if ($kind === 'alt') {
            return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false);
        }

        return str_replace(['"', "'", '<', '>', ' '], ['%22', '%27', '%3C', '%3E', '%20'], $value);
    }

    /**
     * @param  array<int,array{kind:string,original:string,value:string}>  $items
     */
    public static function apply(string $html, array $items): string
    {
        // alt text is found by the image's original file, so it goes before the file is swapped
        $rank = ['alt' => 0, 'text' => 1, 'href' => 2, 'src' => 3];
        usort($items, fn ($a, $b) => ($rank[$a['kind']] ?? 9) <=> ($rank[$b['kind']] ?? 9));
        foreach ($items as $it) {
            $o = (string) $it['original']; $v = (string) $it['value'];
            if ($o === '' || strpos($html, $o) === false) { continue; }
            switch ($it['kind']) {
                case 'text':
                    $html = preg_replace_callback('~(>\s*)'.preg_quote($o, '~').'(\s*<)~u', fn ($m) => $m[1].$v.$m[2], $html);
                    break;
                case 'href':
                    $html = preg_replace_callback('~(<a\b[^>]*?\bhref=")'.preg_quote($o, '~').'(")~i', fn ($m) => $m[1].$v.$m[2], $html);
                    break;
                case 'src': // the whole <img>: the new file replaces src and the saved size variants
                    $html = preg_replace_callback('~<img\b[^>]*?\bsrc="'.preg_quote($o, '~').'"[^>]*>~i', function ($m) use ($o, $v) {
                        $tag = str_replace('src="'.$o.'"', 'src="'.$v.'"', $m[0]);

                        return preg_replace('~\s(?:srcset|sizes|data-srcset|data-src|data-lazy-src)="[^"]*"~i', '', $tag);
                    }, $html);
                    break;
                case 'alt': // original = the image file; value = its new description
                    $html = preg_replace_callback('~<img\b[^>]*?\bsrc="'.preg_quote($o, '~').'"[^>]*>~i', function ($m) use ($v) {
                        $tag = $m[0];
                        if (preg_match('~\salt="[^"]*"~i', $tag)) {
                            return preg_replace('~\salt="[^"]*"~i', ' alt="'.$v.'"', $tag, 1);
                        }

                        return preg_replace('~<img\b~i', '<img alt="'.$v.'"', $tag, 1);
                    }, $html);
                    break;
            }
        }

        return $html;
    }
}
