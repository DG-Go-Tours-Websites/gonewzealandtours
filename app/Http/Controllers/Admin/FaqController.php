<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContentBlock;
use App\Models\ContentItem;
use App\Models\Faq;
use App\Models\Page;
use App\Support\ContentItems;
use App\Support\MirrorPage;
use App\Support\PageAnalysis;
use Illuminate\Http\Request;

/**
 * FAQs, one page at a time: every question with its answer, editable, removable, and new ones can be added.
 * The page's FAQ entries are the accordion blocks of the page; edits go through the content editor's storage (ContentController).
 */
class FaqController extends Controller
{
    public function index(Request $request)
    {
        $pages = Faq::query()->select('page_path')->selectRaw('count(*) as n')->groupBy('page_path')->orderByDesc('n')->get()
            ->map(fn ($r) => ['path' => (string) $r->page_path, 'n' => (int) $r->n, 'title' => Page::where('path', $r->page_path)->value('title') ?: '/'.$r->page_path.'/'])->values();
        abort_if($pages->isEmpty(), 404, 'No FAQs imported yet (run php artisan nz:import).');
        $path = (string) $request->query('p', $pages->first()['path']);
        abort_unless($pages->contains('path', $path) && MirrorPage::file($path), 404);

        $analysis = PageAnalysis::get($path, $request->getSchemeAndHttpHost());
        $saved = ContentItem::where('page', $path)->where('kind', 'text')->get()->keyBy('hash');
        $stored = ContentBlock::where('page', $path)->get();

        $value = function (array $it) use ($saved) {
            $o = $saved->get(ContentItem::hash('text', $it['original']));

            return html_entity_decode($o ? $o->value : $it['original'], ENT_QUOTES | ENT_HTML5);
        };
        $shape = function (array $items) use ($value) {
            $text = array_values(array_filter($items, fn ($i) => $i['kind'] === 'text'));
            if (! $text) { return null; }
            $map = fn ($it) => ['original' => $it['original'], 'value' => $value($it), 'was' => html_entity_decode($it['original'], ENT_QUOTES | ENT_HTML5), 'rich' => $it['rich']];

            return ['q' => $map($text[0]), 'a' => array_map($map, array_slice($text, 1))];
        };

        $faqs = [];
        foreach ($analysis['blocks'] as $b) {
            if (! preg_match('~^<details\b[^>]*e-n-accordion-item~', $b['outer']) || substr_count($b['outer'], '<details') !== 1) { continue; }
            $row = $shape(ContentItems::analyze($b['outer'])['items']);
            if (! $row) { continue; }
            $row += ['hash' => $b['hash'], 'removed' => $stored->contains(fn ($x) => $x->op === 'remove' && $x->hash === $b['hash']), 'adds' => []];
            foreach ($stored->filter(fn ($x) => $x->op === 'add' && $x->hash === $b['hash']) as $add) {
                $copy = $shape(ContentItems::analyze((string) $add->html)['items']);
                if ($copy) {
                    // a copy holds its own words in its markup, so what it holds now is its starting point
                    $copy['q']['value'] = $copy['q']['was'];
                    foreach ($copy['a'] as $i => $a) { $copy['a'][$i]['value'] = $a['was']; }
                    $row['adds'][] = $copy + ['id' => $add->id];
                }
            }
            $faqs[] = $row;
        }

        return view('admin.faqs.index', ['pages' => $pages, 'path' => $path, 'faqs' => $faqs, 'url' => '/'.($path === '' ? '' : $path.'/')]);
    }
}
