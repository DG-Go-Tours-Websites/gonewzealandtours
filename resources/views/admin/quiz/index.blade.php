@extends('layouts.admin')
@section('title', 'Quiz')
@section('content')
<h1 class="mb-1 text-2xl font-semibold">Quiz</h1>
<p class="mb-4 text-sm text-gray-600">The survey on the home page and the quote form. Edit the wording of each question and answer choice; it shows on the website at once. What visitors submit is stored with the wording they saw.</p>
<form method="POST" action="{{ route('admin.quiz.update') }}" class="space-y-6">
    @csrf @method('PUT')
    @forelse ($steps as $s)
        <section class="a-card">
            <label class="a-label" for="q{{ $s->id }}">Question {{ $loop->iteration }}</label>
            <input class="a-input" id="q{{ $s->id }}" name="q[{{ $s->id }}]" value="{{ old('q.'.$s->id, $s->question) }}" maxlength="400" required>
            @if ($s->options->count())
                <div class="mt-3 grid gap-2 sm:grid-cols-2">@foreach ($s->options as $o)<div><label class="sr-only" for="o{{ $o->id }}">Answer {{ $loop->iteration }}</label><input class="a-input" id="o{{ $o->id }}" name="o[{{ $o->id }}]" value="{{ old('o.'.$o->id, $o->label) }}" maxlength="300" required></div>@endforeach</div>
            @endif
        </section>
    @empty<p class="a-card text-sm">The quiz has not been imported yet (run <code>php artisan nz:import</code>).</p>@endforelse
    @if ($steps->count())<button class="a-btn">Save quiz wording</button>@endif
</form>
@endsection
