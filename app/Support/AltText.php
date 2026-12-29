<?php

namespace App\Support;

/**
 * The saved pages give almost every picture an empty alt. For the pictures that carry information (logos, partner logos, team portraits, group photo)
 * the text comes from resources/mirror-snippets/alt-text.json, keyed by file name. Pictures not listed there stay as they are (an empty alt is
 * right for icons and for photos that sit next to their own name or caption). A picture that already has alt text is never changed.
 */
class AltText
{
    /** @var array<string,string>|null */
    private static ?array $map = null;

    public static function apply(string $html): string
    {
        self::$map ??= array_filter((array) json_decode((string) @file_get_contents(resource_path('mirror-snippets/alt-text.json')), true), fn ($v, $k) => $k[0] !== '_', ARRAY_FILTER_USE_BOTH);

        return preg_replace_callback('~<img\b[^>]*>~i', function ($m) {
            $tag = $m[0];
            if (preg_match('~\salt=(["\'])\s*[^"\'\s][^"\']*\1~', $tag) || preg_match('~\s(?:aria-hidden=["\']true|role=["\'](?:presentation|none))~i', $tag)) { return $tag; }
            if (! preg_match('~\ssrc=["\']([^"\']+)["\']~', $tag, $s)) { return $tag; }
            $key = strtolower(preg_replace('~-\d+x\d+$~', '', pathinfo(rawurldecode(strtok($s[1], '?')), PATHINFO_FILENAME)));
            if (! isset(self::$map[$key])) { return $tag; }
            $alt = ' alt="'.htmlspecialchars(self::$map[$key], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'"';

            return preg_match('~\salt=(["\'])[^"\']*\1~', $tag) ? preg_replace('~\salt=(["\'])[^"\']*\1~', $alt, $tag, 1) : preg_replace('~<img\b~i', '<img'.$alt, $tag, 1);
        }, $html) ?? $html;
    }
}
