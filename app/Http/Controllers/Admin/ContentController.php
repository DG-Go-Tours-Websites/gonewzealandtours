<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContentItem;
use App\Models\Package;
use App\Models\Page;
use App\Services\MediaService;
use App\Support\ContentItems;
use App\Support\ContentOverrides;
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
        $items = $this->items($path, $request);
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

        return view('admin.content.edit', ['path' => $path, 'rows' => $rows, 'title' => $this->title($path), 'url' => '/'.($path === '' ? '' : $path.'/'), 'section' => $request->query('section', 'main')]);
    }

    public function update(Request $request)
    {
        $path = $this->path($request);
        $changes = json_decode((string) $request->input('changes'), true);
        abort_unless(is_array($changes), 422);
        $known = [];
        foreach ($this->items($path, $request) as $it) { $known[ContentItem::hash($it['kind'], $it['original'])] = $it; }

        $n = 0;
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
            if (! empty($c['reset'])) { $n++; continue; }
            $rich = $kind === 'text' && $it['rich'];
            $value = ContentItems::clean($kind, (string) ($c['value'] ?? ''), $rich);
            if ($value === '' && ! in_array($kind, ['alt', 'text'], true)) { continue; }
            if ($kind === 'href' && ! preg_match('~^(/|https?://|mailto:|tel:|#)~i', $value)) { continue; }
            if ($kind === 'src' && ! preg_match('~^(/|https?://)~i', $value)) { continue; }
            // nothing to store when the value is what the page already has
            $was = $kind === 'alt' ? (string) ($it['alt'] ?? '') : $orig;
            if (html_entity_decode($value, ENT_QUOTES | ENT_HTML5) === html_entity_decode($was, ENT_QUOTES | ENT_HTML5)) { $n++; continue; }
            ContentItem::create(['page' => $target, 'kind' => $kind, 'hash' => $hash, 'original' => $orig, 'value' => $value, 'rich' => $rich]);
            $n++;
        }
        ContentOverrides::forget();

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
    private function items(string $path, Request $request): array
    {
        $file = MirrorPage::file($path);
        $key = 'nz.items.'.md5($path.'|'.$file.'|'.@filemtime($file).'|'.@filemtime(app_path('Support/ContentItems.php')).'|'.@filemtime(app_path('Support/MirrorOptimizer.php')));

        return Cache::remember($key, 86400, fn () => ContentItems::extract((string) MirrorPage::base($path, $request->getSchemeAndHttpHost())));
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
