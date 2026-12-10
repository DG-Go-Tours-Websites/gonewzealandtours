<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Support\ContentOverrides;
use App\Support\History;
use Illuminate\Http\Request;

class PageController extends Controller
{
    public const KINDS = ['home' => 'Home', 'page' => 'Pages', 'tour_type' => 'Tour types', 'location' => 'Destinations', 'team' => 'Team', 'category' => 'Blog categories', 'blog' => 'Blog posts'];

    public function index(Request $request)
    {
        $kind = $request->query('kind');

        return view('admin.pages.index', [
            'pages' => Page::query()->when($kind, fn ($q) => $q->where('kind', $kind))->when($request->query('q'), fn ($q, $t) => $q->where(fn ($w) => $w->where('title', 'like', "%$t%")->orWhere('path', 'like', "%$t%")))->orderBy('kind')->orderBy('path')->get(),
            'kinds' => self::KINDS, 'kind' => $kind,
        ]);
    }

    public function edit(Page $page)
    {
        return view('admin.pages.edit', ['page' => $page]);
    }

    public function update(Request $request, Page $page)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'h1' => ['nullable', 'string', 'max:300'],
            'seo_title' => ['nullable', 'string', 'max:120'],
            'meta_description' => ['nullable', 'string', 'max:400'],
            'replacements' => ['nullable', 'array', 'max:60'],
            'replacements.*.find' => ['nullable', 'string', 'max:2000'],
            'replacements.*.replace' => ['nullable', 'string', 'max:4000'],
        ]);
        $data['noindex'] = $request->boolean('noindex');
        $data['is_published'] = $request->boolean('is_published');
        $data['replacements'] = collect($data['replacements'] ?? [])->filter(fn ($r) => filled($r['find'] ?? null))->map(fn ($r) => ['find' => $r['find'], 'replace' => (string) ($r['replace'] ?? '')])->values()->all();
        if ($page->path === '') { $data['is_published'] = true; } // the home page cannot be switched off
        $was = History::snap('page', $page);
        $page->update($data);
        History::updated('page', $page, $was);
        ContentOverrides::forget();

        return back()->with('status', 'Page saved. It is live on the website now.');
    }

    public function toggle(Page $page)
    {
        abort_if($page->path === '', 403);
        $was = History::snap('page', $page);
        $page->update(['is_published' => ! $page->is_published]);
        History::updated('page', $page, $was);
        ContentOverrides::forget();

        return back()->with('status', $page->is_published ? 'Page is live again.' : 'Page switched off (visitors see a 404).');
    }
}
