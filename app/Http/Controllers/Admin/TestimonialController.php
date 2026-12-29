<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Testimonial;
use App\Services\MediaService;
use App\Support\ContentOverrides;
use App\Support\History;
use App\Support\Reviews;
use Illuminate\Http\Request;

/** Admin > Testimonials: the reviews shown in the reviews section of the website (App\Support\Reviews). */
class TestimonialController extends Controller
{
    public const PER_PAGE = 10;

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $rows = Testimonial::query()
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('name', 'like', '%'.$q.'%')->orWhere('quote', 'like', '%'.$q.'%')))
            ->orderBy('sort_order')->orderBy('id')->paginate(self::PER_PAGE)->withQueryString();

        return view('admin.testimonials.index', ['rows' => $rows, 'q' => $q, 'total' => Testimonial::count(), 'liveCount' => Testimonial::where('is_published', true)->count(), 'sliderFrom' => Reviews::SLIDER_FROM]);
    }

    public function store(Request $request, MediaService $media)
    {
        $d = $request->validate([
            'name' => ['required', 'string', 'max:150'], 'when_text' => ['nullable', 'string', 'max:100'], 'quote' => ['required', 'string', 'max:2000'],
            'source_label' => ['nullable', 'string', 'max:60'], 'photo' => ['nullable', ...MediaService::RULES],
        ]);
        $name = trim(strip_tags($d['name']));
        $t = Testimonial::create([
            'sort_order' => (int) Testimonial::max('sort_order') + 1, 'name' => $name, 'when_text' => trim(strip_tags($d['when_text'] ?? '')) ?: null, 'quote' => trim(strip_tags($d['quote'])),
            'original_name' => $name, 'original_when' => trim(strip_tags($d['when_text'] ?? '')) ?: null, 'original_quote' => trim(strip_tags($d['quote'])),
            'source_label' => trim(strip_tags($d['source_label'] ?? '')), 'manual' => true, 'is_published' => $request->boolean('is_published', true), 'pages' => null,
            'avatar' => $this->photo($request, $media),
        ]);
        History::created('testimonial', $t);
        ContentOverrides::forget();

        return back()->with('status', 'Review added. It is live on the website now.');
    }

    public function update(Request $request, MediaService $media)
    {
        $d = $request->validate([
            'name' => ['required', 'array'], 'name.*' => ['required', 'string', 'max:150'], 'when' => ['nullable', 'array'], 'when.*' => ['nullable', 'string', 'max:100'],
            'quote' => ['required', 'array'], 'quote.*' => ['required', 'string', 'max:2000'], 'label' => ['nullable', 'array'], 'label.*' => ['nullable', 'string', 'max:60'],
            'order' => ['nullable', 'array'], 'order.*' => ['nullable', 'integer', 'min:0', 'max:100000'], 'photo.*' => ['nullable', ...MediaService::RULES],
        ]);
        foreach (Testimonial::whereIn('id', array_keys($d['name']))->get() as $t) {
            $was = History::snap('testimonial', $t);
            $t->fill([
                'name' => trim(strip_tags($d['name'][$t->id])), 'when_text' => trim(strip_tags($d['when'][$t->id] ?? '')) ?: null, 'quote' => trim(strip_tags($d['quote'][$t->id])),
                'source_label' => trim(strip_tags($d['label'][$t->id] ?? '')),
                'is_published' => (bool) ($request->input('published.'.$t->id)),
                'sort_order' => (int) ($d['order'][$t->id] ?? $t->sort_order),
            ]);
            // "show on every page": an imported review otherwise stays on the pages it came from
            if ($request->input('all_pages.'.$t->id)) {
                $t->pages = null;
            }
            if ($request->hasFile('photo.'.$t->id)) {
                $t->avatar = $this->photo($request, $media, 'photo.'.$t->id) ?: $t->avatar;
            }
            $t->save();
            History::updated('testimonial', $t, $was);
        }
        ContentOverrides::forget();

        return back()->with('status', 'Testimonials saved. They are live on the website now.');
    }

    public function destroy(Testimonial $testimonial)
    {
        History::deleted('testimonial', $testimonial);
        $testimonial->delete();
        ContentOverrides::forget();

        return back()->with('status', 'Review deleted.');
    }

    private function photo(Request $request, MediaService $media, string $key = 'photo'): ?string
    {
        if (! $request->hasFile($key)) {
            return null;
        }
        try {
            return '/storage/'.$media->storeImage($request->file($key), 'reviews')['path'];
        } catch (\Throwable $e) {
            report($e);

            return null;
        }
    }
}
