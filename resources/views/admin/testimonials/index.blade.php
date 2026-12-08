@extends('layouts.admin')
@section('title', 'Testimonials')
@section('content')
<h1 class="mb-1 text-2xl font-semibold">Testimonials</h1>
<p class="mb-4 text-sm text-gray-600">The reviews in the website's carousels (home, About Us, Testimonials). Edit the name, the date text or the review and save; it shows on the website at once. Each review appears everywhere it already does.</p>
<form method="POST" action="{{ route('admin.testimonials.update') }}" class="space-y-4">
    @csrf @method('PUT')
    @forelse ($rows as $t)
        <section class="a-card grid gap-3 md:grid-cols-3">
            <div><label class="a-label" for="n{{ $t->id }}">Name</label><input class="a-input" id="n{{ $t->id }}" name="name[{{ $t->id }}]" value="{{ old('name.'.$t->id, $t->name) }}" maxlength="150" required></div>
            <div><label class="a-label" for="w{{ $t->id }}">When (e.g. 3 days ago)</label><input class="a-input" id="w{{ $t->id }}" name="when[{{ $t->id }}]" value="{{ old('when.'.$t->id, $t->when_text) }}" maxlength="100"></div>
            <div class="md:col-span-3"><label class="a-label" for="q{{ $t->id }}">Review</label><textarea class="a-input" id="q{{ $t->id }}" name="quote[{{ $t->id }}]" rows="3" maxlength="2000" required>{{ old('quote.'.$t->id, $t->quote) }}</textarea></div>
        </section>
    @empty<p class="a-card text-sm">No testimonials imported yet (run <code>php artisan nz:import</code>).</p>@endforelse
    @if ($rows->count())<button class="a-btn">Save testimonials</button>@endif
</form>
@endsection
