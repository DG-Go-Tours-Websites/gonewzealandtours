<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\QuizOption;
use App\Models\QuizStep;
use App\Support\ContentOverrides;
use App\Support\History;
use Illuminate\Http\Request;

class QuizController extends Controller
{
    public function index()
    {
        return view('admin.quiz.index', ['steps' => QuizStep::with('options')->orderBy('sort_order')->get()]);
    }

    /** Wording of the survey questions and answer choices (the choices people click keep their saved values). */
    public function update(Request $request)
    {
        $d = $request->validate(['q' => ['required', 'array'], 'q.*' => ['required', 'string', 'max:400'], 'o' => ['nullable', 'array'], 'o.*' => ['required', 'string', 'max:300']]);
        foreach (QuizStep::whereIn('id', array_keys($d['q']))->get() as $s) {
            $was = History::snap('quiz_step', $s);
            $s->update(['question' => trim(strip_tags($d['q'][$s->id]))]);
            History::updated('quiz_step', $s, $was);
        }
        foreach (QuizOption::whereIn('id', array_keys($d['o'] ?? []))->get() as $o) {
            $was = History::snap('quiz_option', $o);
            $o->update(['label' => trim(strip_tags($d['o'][$o->id]))]);
            History::updated('quiz_option', $o, $was);
        }
        ContentOverrides::forget();

        return back()->with('status', 'Quiz wording saved. It is live on the website now.');
    }
}
