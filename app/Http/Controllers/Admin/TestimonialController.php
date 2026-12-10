<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Testimonial;
use App\Support\ContentOverrides;
use App\Support\History;
use Illuminate\Http\Request;

class TestimonialController extends Controller
{
    public function index()
    {
        return view('admin.testimonials.index', ['rows' => Testimonial::orderBy('sort_order')->orderBy('id')->get()]);
    }

    public function update(Request $request)
    {
        $d = $request->validate(['name' => ['required', 'array'], 'name.*' => ['required', 'string', 'max:150'], 'when' => ['nullable', 'array'], 'when.*' => ['nullable', 'string', 'max:100'], 'quote' => ['required', 'array'], 'quote.*' => ['required', 'string', 'max:2000']]);
        foreach (Testimonial::whereIn('id', array_keys($d['name']))->get() as $t) {
            $was = History::snap('testimonial', $t);
            $t->update(['name' => trim(strip_tags($d['name'][$t->id])), 'when_text' => trim(strip_tags($d['when'][$t->id] ?? '')) ?: null, 'quote' => trim(strip_tags($d['quote'][$t->id]))]);
            History::updated('testimonial', $t, $was);
        }
        ContentOverrides::forget();

        return back()->with('status', 'Testimonials saved. They are live on the website now.');
    }
}
