<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContentBlock;
use App\Models\ContentItem;
use App\Models\Package;
use App\Models\Page;
use App\Services\MediaService;
use App\Support\ContentItems;
use App\Support\ContentOverrides;
use App\Support\History;
use App\Support\MirrorPage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * "Edit content": every text, link and image on one page, editable. The list is read from the page exactly as visitors get it
 * (App\Support\ContentItems); an edit is stored per page or for the whole site (header, footer, menus) and applied when the page is served.
 */
class ContentController extends Controller
{
    public function edit(Request $request)
    {
        $path = $this->path($request);
        $analysis = $this->analysis($path, $request);
        $items = $analysis['items'];
        $saved = ContentItem::whereIn('page', [$path, '*'])->get()->groupBy(fn ($c) => $c->hash);

        $rows = [];
        foreach ($items as $it) {
            if ($it['kind'] === 'src' && preg_match('~/blank\.gif$~', $it['original'])) { continue; }
            $hash = ContentItem::hash($it['kind'], $it['original']);
            $own = $saved->get($hash)?->firstWhere('page', $path) ?? $saved->get($hash)?->firstWhere('page', '*');
            $row = [
                'key' => $hash, 'kind' => $it['kind'], 'original' => $it['original'], 'tag' => $it['tag'], 'section' => $it['section'], 'count' => $it['count'], 'rich' => $it['rich'],
                'orig_text' => $this->show($it['kind'], $it['original'], $it['rich']),
                'value' => $own ? $this->show($it['kind'], $own->value, $own->rich) : $this->show($it['kind'], $it['original'], $it['rich']),
                'scope' => $own ? ($own->page === '*' ? 'site' : 'page') : ($it['section'] === 'main' ? 'page' : 'site'),
                'edited' => (bool) $own,
            ];
            if ($it['kind'] === 'src') {
                $altRow = $saved->get(ContentItem::hash('alt', $it['original']))?->first();
                $row['alt_orig'] = html_entity_decode($it['alt'] ?? '', ENT_QUOTES | ENT_HTML5);
                $row['alt'] = $altRow ? html_entity_decode($altRow->value, ENT_QUOTES | ENT_HTML5) : $row['alt_orig'];
                $row['alt_edited'] = (bool) $altRow;
            }
            $rows[] = $row;
        }

        $stored = ContentBlock::where('page', $path)->get();
        $blocks = [];
        foreach ($analysis['blocks'] as $b) {
            $blocks[] = ['hash' => $b['hash'], 'preview' => $b['preview'], 'label' => $b['label'], 'group' => $b['group'], 'n' => $b['n'], 'at' => $b['at'], 'count' => $b['count'],
                'removed' => $stored->contains(fn ($x) => $x->op === 'remove' && $x->hash === $b['hash']),
                'adds' => $stored->filter(fn ($x) => $x->op === 'add' && $x->hash === $b['hash'])->map(fn ($x) => ['id' => $x->id, 'preview' => $this->preview((string) $x->html)])->values()->all()];
        }

        return view('admin.content.edit', ['blocks' => $blocks, 'path' => $path, 'rows' => $rows, 'title' => $this->title($path), 'url' => '/'.($path === '' ? '' : $path.'/'), 'section' => $request->query('section', 'main')]);
    }

    public function update(Request $request)
    {
        $path = $this->path($request);
        $changes = json_decode((string) $request->input('changes'), true);
        abort_unless(is_array($changes), 422);
        $known = [];
        foreach ($this->analysis($path, $request)['items'] as $it) { $known[ContentItem::hash($it['kind'], $it['original'])] = $it; }

        $n = 0;
        $prev = ContentItem::whereIn('page', [$path, '*'])->get()->keyBy(fn ($r) => $r->page.'|'.$r->hash);
        $log = [];
        foreach (array_slice($changes, 0, 3000) as $c) {
            $kind = (string) ($c['kind'] ?? ''); $orig = (string) ($c['original'] ?? '');
            // an alt text belongs to an image the page really has; the others must be a real item of the page
            $probe = $kind === 'alt' ? ContentItem::hash('src', $orig) : ContentItem::hash($kind, $orig);
            if (! in_array($kind, ['text', 'href', 'src', 'alt'], true) || ! isset($known[$probe])) { continue; }
            $it = $known[$probe];
            $hash = ContentItem::hash($kind, $orig);
            $target = ($c['scope'] ?? 'page') === 'site' ? '*' : $path;
            // drop both scopes first: one edit per item
            ContentItem::where('hash', $hash)->whereIn('page', [$path, '*'])->delete();
            $old = $prev->get($path.'|'.$hash) ?? $prev->get('*|'.$hash);
            $note = function (?string $after) use (&$log, $kind, $orig, $hash, $target, $it, $old) {
                if (($old?->value) === $after) { return; }
                $log[$hash] = ['kind' => $kind, 'original' => $orig, 'page' => $target, 'rich' => $kind === 'text' && $it['rich'], 'before' => $old?->value, 'after' => $after];
            };
            if (! empty($c['reset'])) { $note(null); $n++; continue; }
            $rich = $kind === 'text' && $it['rich'];
            $value = ContentItems::clean($kind, (string) ($c['value'] ?? ''), $rich);
            if ($value === '' && ! in_array($kind, ['alt', 'text'], true)) { continue; }
            if ($kind === 'href' && ! preg_match('~^(/|https?://|mailto:|tel:|#)~i', $value)) { continue; }
            if ($kind === 'src' && ! preg_match('~^(/|https?://)~i', $value)) { continue; }
            // nothing to store when the value is what the page already has
            $was = $kind === 'alt' ? (string) ($it['alt'] ?? '') : $orig;
            if (html_entity_decode($value, ENT_QUOTES | ENT_HTML5) === html_entity_decode($was, ENT_QUOTES | ENT_HTML5)) { $note(null); $n++; continue; }
            ContentItem::create(['page' => $target, 'kind' => $kind, 'hash' => $hash, 'original' => $orig, 'value' => $value, 'rich' => $rich]);
            $note($value);
            $n++;
        }
        History::content($this->title($path), $log);
        ContentOverrides::forget();

        if ($back = $this->back($request)) { return redirect($back)->with('status', $n ? "Saved {$n} change".($n === 1 ? '' : 's').'. It is live on the website now.' : 'Nothing was changed.'); }

        return redirect()->route('admin.content.edit', array_filter(['p' => $path, 'section' => $request->input('section')], fn ($v) => $v !== null))->with('status', $n ? "Saved {$n} change".($n === 1 ? '' : 's').'. It is live on the website now.' : 'Nothing was changed.');
    }

    public function upload(Request $request, MediaService $media)
    {
        $request->validate(['image' => ['required', ...MediaService::RULES]]);
        try {
            $stored = $media->storeImage($request->file('image'), 'content');
        } catch (\Throwable $e) {
            return response()->json(['error' => 'Could not use that image.'], 422);
        }

        return response()->json(['url' => '/storage/'.$stored['path']]);
    }

    private function path(Request $request): string
    {
        $path = trim((string) $request->query('p', $request->input('p', '')), '/');
        abort_if(str_contains($path, '..') || MirrorPage::file($path) === null, 404);

        return $path;
    }

    /** The page's items, read once per saved file (cached) from the page exactly as served. */
    private function analysis(string $path, Request $request): array
    {
        return \App\Support\PageAnalysis::get($path, $request->getSchemeAndHttpHost());
    }

    /** Another admin screen that sent the request (FAQs) can ask to come back to itself. */
    private function back(Request $request): ?string
    {
        $b = (string) $request->input('back', '');

        return str_starts_with($b, '/admin/') && ! str_contains($b, '//') ? $b : null;
    }

    /** First words of a block's markup, to tell blocks apart in lists. */
    private function preview(string $html): string
    {
        return preg_match('~>\s*([^<>]*[\p{L}\p{N}][^<>]{1,200})\s*<~u', $html, $m) ? mb_substr(trim(html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5)), 0, 90) : '(block)';
    }

    /** The editable items inside one block (an original block, or a copy added earlier), for the "add a copy" form. */
    public function blockItems(Request $request)
    {
        $path = $this->path($request);
        if ($id = $request->query('id')) {
            $html = (string) ContentBlock::where('page', $path)->where('op', 'add')->findOrFail($id)->html;
        } else {
            $html = (string) (collect($this->analysis($path, $request)['blocks'])->firstWhere('hash', (string) $request->query('h'))['outer'] ?? '');
            abort_if($html === '', 404);
        }
        $out = [];
        foreach (ContentItems::analyze($html)['items'] as $it) {
            if ($it['kind'] === 'src' && preg_match('~/blank\.gif$~', $it['original'])) { continue; }
            $out[] = ['kind' => $it['kind'], 'original' => $it['original'], 'rich' => $it['rich'], 'tag' => $it['tag'],
                'value' => $this->show($it['kind'], $it['original'], $it['rich']), 'alt' => $it['kind'] === 'src' ? html_entity_decode($it['alt'] ?? '', ENT_QUOTES | ENT_HTML5) : null];
        }

        return response()->json(['items' => array_slice($out, 0, 80)]);
    }

    /** Remove / restore a block, add a copy of it, edit or delete a copy. */
    public function blocks(Request $request)
    {
        $path = $this->path($request);
        $action = (string) $request->input('action');
        $blocks = collect($this->analysis($path, $request)['blocks']);
        $block = $blocks->firstWhere('hash', (string) $request->input('hash'));
        $msg = 'Done.';

        if ($action === 'remove' && $block) {
            ContentBlock::firstOrCreate(['page' => $path, 'op' => 'remove', 'hash' => $block['hash']], ['anchor' => $block['outer']]);
            $msg = 'Block removed from the page.';
        } elseif ($action === 'restore') {
            ContentBlock::where(['page' => $path, 'op' => 'remove', 'hash' => (string) $request->input('hash')])->delete();
            $msg = 'Block is back on the page.';
        } elseif ($action === 'delete') {
            ContentBlock::where('page', $path)->where('op', 'add')->where('id', (int) $request->input('id'))->delete();
            $msg = 'Copy deleted.';
        } elseif ($action === 'add' || $action === 'update') {
            $edits = json_decode((string) $request->input('items'), true);
            abort_unless(is_array($edits), 422);
            if ($action === 'add') {
                abort_unless($block, 404);
                $base = $block['outer'];
            } else {
                $row = ContentBlock::where('page', $path)->where('op', 'add')->findOrFail((int) $request->input('id'));
                $base = (string) $row->html;
            }
            $known = [];
            foreach (ContentItems::analyze($base)['items'] as $it) { $known[$it['kind'].'|'.$it['original']] = $it; }
            $apply = [];
            foreach (array_slice($edits, 0, 120) as $e) {
                $kind = (string) ($e['kind'] ?? ''); $orig = (string) ($e['original'] ?? '');
                if (! isset($known[$kind.'|'.$orig]) && ! ($kind === 'alt' && isset($known['src|'.$orig]))) { continue; }
                $it = $known[$kind.'|'.$orig] ?? $known['src|'.$orig];
                $value = ContentItems::clean($kind, (string) ($e['value'] ?? ''), $kind === 'text' && $it['rich']);
                if ($kind === 'href' && ! preg_match('~^(/|https?://|mailto:|tel:|#)~i', $value)) { continue; }
                if ($kind === 'src' && ! preg_match('~^(/|https?://)~i', $value)) { continue; }
                $was = $kind === 'alt' ? (string) ($it['alt'] ?? '') : $orig;
                if (html_entity_decode($value, ENT_QUOTES | ENT_HTML5) === html_entity_decode($was, ENT_QUOTES | ENT_HTML5)) { continue; }
                $apply[] = ['kind' => $kind, 'original' => $orig, 'value' => $value];
            }
            $html = ContentItems::apply($base, $apply);
            if ($action === 'add') {
                ContentBlock::create(['page' => $path, 'op' => 'add', 'hash' => $block['hash'], 'anchor' => $block['outer'], 'html' => $html]);
                $msg = 'Copy added after the block. It is live on the website now.';
            } else {
                $row->update(['html' => $html]);
                $msg = 'Copy saved.';
            }
        } else {
            abort(422);
        }
        ContentOverrides::forget();

        if ($back = $this->back($request)) { return redirect($back)->with('status', $msg); }

        return redirect()->route('admin.content.edit', ['p' => $path, 'section' => 'blocks'])->with('status', $msg);
    }

    /** What the admin sees in the box: plain text for plain items, the formatting tags for rich ones. */
    private function show(string $kind, string $value, bool $rich): string
    {
        return ($kind === 'text' && $rich) || $kind === 'src' || $kind === 'href' ? $value : html_entity_decode($value, ENT_QUOTES | ENT_HTML5);
    }

    private function title(string $path): string
    {
        if (preg_match('~^package/([^/]+)$~', $path, $m)) {
            return Package::where('slug', $m[1])->value('title') ?: $path;
        }

        return Page::where('path', $path)->value('title') ?: ($path === '' ? 'Home' : $path);
    }
}
