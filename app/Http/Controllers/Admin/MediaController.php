<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Media;
use App\Services\MediaService;
use Illuminate\Http\Request;

/** Admin > Media: every image uploaded in the admin, with its alt text, size and a copyable address. */
class MediaController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $show = in_array($request->query('show'), ['missing', 'site', 'uploads'], true) ? $request->query('show') : 'all';
        $items = Media::query()
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('path', 'like', "%{$q}%")->orWhere('alt', 'like', "%{$q}%")))
            ->when($show === 'missing', fn ($w) => $w->where(fn ($x) => $x->whereNull('alt')->orWhere('alt', '')))
            ->when($show === 'site', fn ($w) => $w->where('path', 'like', 'wp-content/%'))
            ->when($show === 'uploads', fn ($w) => $w->where('path', 'not like', 'wp-content/%'))
            ->latest('id')->paginate(48)->withQueryString();

        return view('admin.media.index', [
            'items' => $items, 'q' => $q, 'show' => $show,
            'counts' => [
                'all' => Media::count(),
                'missing' => Media::where(fn ($x) => $x->whereNull('alt')->orWhere('alt', ''))->count(),
                'site' => Media::where('path', 'like', 'wp-content/%')->count(),
                'uploads' => Media::where('path', 'not like', 'wp-content/%')->count(),
            ],
        ]);
    }

    public function store(Request $request, MediaService $media)
    {
        $request->validate(['files' => ['required', 'array', 'max:20'], 'files.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:6144'], 'alt' => ['nullable', 'string', 'max:200']]);
        $n = 0;
        foreach ($request->file('files') as $file) {
            try {
                $row = $media->storeImage($file, 'library');
                if (filled($request->input('alt'))) {
                    Media::where('path', $row['path'])->update(['alt' => trim($request->input('alt'))]);
                }
                $n++;
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return back()->with('status', $n ? "Uploaded {$n} image".($n === 1 ? '' : 's').'.' : 'None of those files could be used.');
    }

    public function import()
    {
        $n = \App\Services\MediaImporter::run();

        return back()->with('status', $n ? "Added {$n} existing image".($n === 1 ? '' : 's').' to the library.' : 'Every image in storage is already listed.');
    }

    public function update(Request $request, Media $media)
    {
        $data = $request->validate(['alt' => ['nullable', 'string', 'max:200'], 'credit' => ['nullable', 'string', 'max:200']]);
        $media->update(['alt' => trim((string) ($data['alt'] ?? '')) ?: null, 'credit' => trim((string) ($data['credit'] ?? '')) ?: null]);

        return back()->with('status', 'Saved.');
    }

    public function destroy(Media $media, MediaService $service)
    {
        if ($media->isSite()) { // a picture the website itself uses: only the list entry goes
            $media->delete();

            return back()->with('status', 'Removed from the list. The picture is still on the website.');
        }
        foreach (array_unique(array_merge([$media->path], array_values((array) $media->variants))) as $p) {
            $service->delete($p);
        }
        $media->delete();

        return back()->with('status', 'Image deleted. If a page still used it, that spot will show no picture until you choose another.');
    }
}
