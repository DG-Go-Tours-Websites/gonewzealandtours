<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Package;
use App\Services\MediaService;
use App\Support\ContentOverrides;
use App\Support\History;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PackageController extends Controller
{
    public function index(Request $request)
    {
        return view('admin.packages.index', ['packages' => Package::query()->when($request->query('q'), fn ($q, $t) => $q->where('title', 'like', "%$t%"))->orderBy('title')->get()]);
    }

    public function create()
    {
        return view('admin.packages.form', ['package' => new Package(['is_published' => true]), 'templates' => Package::whereNull('template_slug')->orderBy('title')->get(['slug', 'title'])]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request, null);
        $data['template_slug'] = $request->validate(['template_slug' => ['required', 'exists:packages,slug']])['template_slug'];
        $tpl = Package::where('slug', $data['template_slug'])->firstOrFail();
        // Shows the template's saved page with this title; its original title text is the one that gets swapped.
        $data['original'] = ['title' => $tpl->original['title'] ?? $tpl->title, 'duration' => $tpl->original['duration'] ?? $tpl->duration, 'image_url' => $tpl->original['image_url'] ?? $tpl->image_url, 'seo_title' => $tpl->original['seo_title'] ?? null, 'meta_description' => $tpl->original['meta_description'] ?? null];
        $package = Package::create($data);
        History::created('package', $package);
        ContentOverrides::forget();

        return redirect()->route('admin.packages.edit', $package)->with('status', 'Package added. It shows the layout of "'.$tpl->title.'" with your title, and is live at '.$package->url.' (it is not added to the card lists on other pages).');
    }

    public function edit(Package $package)
    {
        return view('admin.packages.form', ['package' => $package, 'templates' => collect()]);
    }

    public function update(Request $request, Package $package)
    {
        $data = $this->validated($request, $package);
        $was = History::snap('package', $package);
        $package->update($data);
        History::updated('package', $package, $was);
        ContentOverrides::forget();

        return back()->with('status', 'Package saved. It is live on the website now.');
    }

    public function toggle(Package $package)
    {
        $was = History::snap('package', $package);
        $package->update(['is_published' => ! $package->is_published]);
        History::updated('package', $package, $was);
        ContentOverrides::forget();

        return back()->with('status', $package->is_published ? 'Package is live again.' : 'Package hidden: its page shows a 404 and it is removed from card lists.');
    }

    public function destroy(Package $package)
    {
        abort_unless($package->template_slug, 403, 'Saved packages cannot be deleted; switch them off instead.');
        $package->delete();
        History::deleted('package', $package);
        ContentOverrides::forget();

        return redirect()->route('admin.packages.index')->with('status', 'Package moved to the Trash. You can restore it there for '.History::TRASH_DAYS.' days.');
    }

    private function validated(Request $request, ?Package $package): array
    {
        $rules = [
            'title' => ['required', 'string', 'max:200'],
            'duration' => ['nullable', 'string', 'max:80'],
            'seo_title' => ['nullable', 'string', 'max:120'],
            'meta_description' => ['nullable', 'string', 'max:400'],
            'replacements' => ['nullable', 'array', 'max:60'],
            'replacements.*.find' => ['nullable', 'string', 'max:2000'],
            'replacements.*.replace' => ['nullable', 'string', 'max:4000'],
        ];
        if (! $package) {
            $rules['slug'] = ['nullable', 'alpha_dash', 'max:120', 'unique:packages,slug'];
        }
        $d = $request->validate($rules);
        $d['noindex'] = $request->boolean('noindex');
        $d['is_published'] = $request->boolean('is_published');
        $d['replacements'] = collect($d['replacements'] ?? [])->filter(fn ($r) => filled($r['find'] ?? null))->map(fn ($r) => ['find' => $r['find'], 'replace' => (string) ($r['replace'] ?? '')])->values()->all();
        if (! $package) {
            $d['slug'] = $d['slug'] ?: Str::slug($d['title']);
            abort_if(Package::where('slug', $d['slug'])->exists(), 422, 'That URL is taken.');
        }

        return $d;
    }

    private function image(Request $request, MediaService $media): ?string
    {
        return $request->hasFile('image') ? '/storage/'.$media->storeImage($request->file('image'), 'packages')['path'] : null;
    }
}
