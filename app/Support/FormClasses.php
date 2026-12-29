<?php

namespace App\Support;

/**
 * Adds fixed "oai-*" class names to the inputs of the website forms (the Ninja Forms definitions in the page tell the form script
 * which class to put on each input), so tools can find the right field on any form:
 *   oai-first-name, oai-last-name, oai-full-name, oai-email, oai-phone-cc (country code), oai-phone, oai-postal-code
 * Nothing changes visually. ?nzoff=oai shows the page without them.
 */
class FormClasses
{
    /** the oai class for one field definition, or null */
    public static function classFor(array $f): ?string
    {
        $type = (string) ($f['type'] ?? '');
        $label = trim(strip_tags((string) ($f['label'] ?? '')));

        return match (true) {
            $type === 'firstname', $type === 'textbox' && preg_match('/^first\s*name\b/i', $label) === 1 => 'oai-first-name',
            $type === 'lastname', $type === 'textbox' && preg_match('/^(last|sur)\s*name\b/i', $label) === 1 => 'oai-last-name',
            $type === 'textbox' && preg_match('/^(full\s*)?name\b/i', $label) === 1 => 'oai-full-name',
            $type === 'email' => 'oai-email',
            $type === 'phone' => 'oai-phone',
            $type === 'listselect' && preg_match('/country\s*code|dial(ing)?\s*code|phone\s*code/i', $label) === 1 => 'oai-phone-cc',
            in_array($type, ['textbox', 'zip'], true) && preg_match('/post(al)?\s*code|zip/i', $label) === 1, $type === 'zip' => 'oai-postal-code',
            default => null,
        };
    }

    public static function apply(string $html): string
    {
        if (! str_contains($html, 'form.fields=')) {
            return $html;
        }

        return preg_replace_callback('~(form\.fields=)(\[.*?\])(;(?=nfForms\.push))~s', function ($m) {
            $fields = json_decode($m[2], true);
            if (! is_array($fields)) {
                return $m[0];
            }
            foreach ($fields as &$f) {
                if (! is_array($f) || ! ($cls = self::classFor($f))) {
                    continue;
                }
                $have = preg_split('/\s+/', trim((string) ($f['element_class'] ?? '')), -1, PREG_SPLIT_NO_EMPTY);
                if (! in_array($cls, $have, true)) {
                    $f['element_class'] = trim(implode(' ', [...$have, $cls]));
                }
            }
            unset($f);
            $json = json_encode($fields);

            return $json === false ? $m[0] : $m[1].$json.$m[3];
        }, $html) ?? $html;
    }
}
