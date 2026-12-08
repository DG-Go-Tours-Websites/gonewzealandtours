<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use App\Support\ContentOverrides;
use Illuminate\Http\Request;

class FaqController extends Controller
{
    public function index()
    {
        return view('admin.faqs.index', ['faqs' => Faq::orderBy('page_path')->orderBy('sort_order')->get()]);
    }

    /** Questions only: the answer text is edited with "Find and replace" on the FAQ page under Pages. */
    public function update(Request $request)
    {
        $rows = $request->validate(['q' => ['required', 'array'], 'q.*' => ['required', 'string', 'max:400']])['q'];
        foreach (Faq::whereIn('id', array_keys($rows))->get() as $faq) {
            $faq->update(['question' => trim(strip_tags($rows[$faq->id]))]);
        }
        ContentOverrides::forget();

        return back()->with('status', 'FAQ questions saved. They are live on the website now.');
    }
}
