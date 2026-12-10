<?php

namespace App\Support;

use App\Models\AdminUser;
use App\Models\Package;
use App\Models\Page;
use App\Models\QuizOption;
use App\Models\QuizStep;
use App\Models\Revision;
use App\Models\Testimonial;
use Illuminate\Database\Eloquent\Model;

/**
 * The admin's history: what changed, who changed it, and the values before and after, so a change can be undone.
 * Passwords are never recorded. Deleted packages and admin users wait in the Trash (see TrashController).
 */
class History
{
    public const TRASH_DAYS = 60;
    public const HISTORY_DAYS = 365;

    public const TYPES = [
        'package' => ['label' => 'Package', 'model' => Package::class, 'name' => 'title', 'fields' => [
            'title' => 'Title', 'duration' => 'Duration', 'seo_title' => 'SEO title', 'meta_description' => 'Meta description',
            'noindex' => 'Google visibility', 'is_published' => 'On the website', 'replacements' => 'Find and replace',
        ]],
        'page' => ['label' => 'Page', 'model' => Page::class, 'name' => 'title', 'fields' => [
            'title' => 'Title', 'h1' => 'Main heading', 'seo_title' => 'SEO title', 'meta_description' => 'Meta description',
            'noindex' => 'Google visibility', 'is_published' => 'On the website', 'replacements' => 'Find and replace',
        ]],
        'admin_user' => ['label' => 'Admin user', 'model' => AdminUser::class, 'name' => 'name', 'fields' => ['name' => 'Name', 'email' => 'Email']],
        'testimonial' => ['label' => 'Testimonial', 'model' => Testimonial::class, 'name' => 'name', 'fields' => ['name' => 'Name', 'when_text' => 'When', 'quote' => 'Quote']],
        'quiz_step' => ['label' => 'Quiz question', 'model' => QuizStep::class, 'name' => 'question', 'fields' => ['question' => 'Question']],
        'quiz_option' => ['label' => 'Quiz answer', 'model' => QuizOption::class, 'name' => 'label', 'fields' => ['label' => 'Answer']],
        'content' => ['label' => 'Page text', 'model' => null, 'name' => null, 'fields' => []],
    ];

    public const ACTIONS = ['created' => 'Created', 'updated' => 'Edited', 'deleted' => 'Deleted', 'restored' => 'Restored', 'purged' => 'Deleted for good'];
    public const KINDS = ['text' => 'Text', 'href' => 'Link', 'src' => 'Image', 'alt' => 'Image description'];

    /** The tracked fields of a record right now. */
    public static function snap(string $type, Model $m): array
    {
        $o = [];
        foreach (array_keys(self::TYPES[$type]['fields']) as $f) {
            $o[$f] = $m->getAttribute($f);
        }

        return $o;
    }

    public static function log(string $type, ?Model $m, string $action, ?array $before, ?array $after, ?array $meta = null, ?string $label = null): void
    {
        $u = auth('admin')->user();
        Revision::create([
            'admin_user_id' => $u?->id, 'admin_name' => $u?->name ?: 'System', 'type' => $type, 'subject_id' => $m?->getKey(),
            'subject_label' => mb_substr($label ?? self::name($type, $m), 0, 190), 'action' => $action, 'before' => $before, 'after' => $after, 'meta' => $meta,
        ]);
    }

    public static function name(string $type, ?Model $m): string
    {
        $col = self::TYPES[$type]['name'] ?? null;
        if (! $m || ! $col) { return ''; }

        return trim(preg_replace('~\s+~', ' ', strip_tags((string) $m->getAttribute($col)))) ?: '#'.$m->getKey();
    }

    /** Record an edit: only the fields that really changed are kept; nothing is written when nothing changed. */
    public static function updated(string $type, Model $m, array $before, string $action = 'updated'): void
    {
        $after = self::snap($type, $m);
        $b = $a = [];
        foreach ($after as $f => $v) {
            if (json_encode($before[$f] ?? null) !== json_encode($v)) { $b[$f] = $before[$f] ?? null; $a[$f] = $v; }
        }
        if ($a) { self::log($type, $m, $action, $b, $a); }
    }

    public static function created(string $type, Model $m): void { self::log($type, $m, 'created', null, self::snap($type, $m)); }

    public static function deleted(string $type, Model $m): void { self::log($type, $m, 'deleted', self::snap($type, $m), null); }

    public static function fromTrash(string $type, Model $m): void { self::log($type, $m, 'restored', ['_trash' => 'In the Trash'], ['_trash' => 'Restored']); }

    public static function purged(string $type, Model $m): void { self::log($type, $m, 'purged', null, null); }

    /** Page text, link and image edits: $items = [key => [kind, original, page, rich, before, after]] where a null value means "the page's own original". */
    public static function content(string $pageLabel, array $items): void
    {
        if (! $items) { return; }
        $before = $after = $meta = [];
        foreach ($items as $key => $i) {
            $before[$key] = $i['before']; $after[$key] = $i['after'];
            $meta[$key] = ['kind' => $i['kind'], 'original' => mb_substr($i['original'], 0, 2000), 'page' => $i['page'], 'rich' => (bool) $i['rich']];
        }
        self::log('content', null, 'updated', $before, $after, $meta, $pageLabel);
    }

    /** [label, before, after] rows shown under "What changed". */
    public static function changes(Revision $r): array
    {
        $out = [];
        if (isset($r->after['_trash'])) { return [['Trash', $r->before['_trash'] ?? '', $r->after['_trash']]]; }
        foreach ($r->after ?? [] as $f => $v) {
            $out[] = [self::label($r, $f), $r->action === 'created' ? '' : self::show($r, $f, $r->before[$f] ?? null), self::show($r, $f, $v)];
        }

        return $out;
    }

    public static function label(Revision $r, string $field): string
    {
        if ($r->type === 'content') {
            $m = $r->meta[$field] ?? [];
            $what = trim(preg_replace('~\s+~', ' ', html_entity_decode(strip_tags((string) ($m['original'] ?? '')), ENT_QUOTES | ENT_HTML5)));

            return (self::KINDS[$m['kind'] ?? 'text'] ?? 'Text').': '.mb_strimwidth($what, 0, 70, '…');
        }

        return self::TYPES[$r->type]['fields'][$field] ?? ucfirst($field);
    }

    /** A stored value, written the way an admin reads it. */
    public static function show(Revision|string $r, string $field, mixed $v): string
    {
        $type = $r instanceof Revision ? $r->type : $r;
        if ($type === 'content') {
            return $v === null ? '(the original text)' : trim(html_entity_decode((string) $v, ENT_QUOTES | ENT_HTML5));
        }
        if ($field === 'is_published') { return $v ? 'Live' : 'Hidden (404)'; }
        if ($field === 'noindex') { return $v ? 'Hidden from Google' : 'Shown in Google'; }
        if (is_bool($v)) { return $v ? 'Yes' : 'No'; }
        if (is_array($v)) {
            return $v ? implode("\n", array_map(fn ($x) => is_array($x) ? ($x['find'] ?? '').' → '.($x['replace'] ?? '') : (string) $x, $v)) : '(none)';
        }

        return $v === null || $v === '' ? '(empty)' : (string) $v;
    }

    /** Old trash and old history leave for good (also run daily by `nz:purge-trash`). */
    public static function purgeExpired(): void
    {
        $cut = now()->subDays(self::TRASH_DAYS);
        foreach ([[Package::class, 'package'], [AdminUser::class, 'admin_user']] as [$class, $type]) {
            foreach ($class::onlyTrashed()->where('deleted_at', '<', $cut)->get() as $m) {
                $m->forceDelete();
                self::log($type, $m, 'purged', null, null);
            }
        }
        Revision::where('created_at', '<', now()->subDays(self::HISTORY_DAYS))->delete();
    }
}
