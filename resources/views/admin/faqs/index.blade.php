@extends('layouts.admin')
@section('title', 'FAQs')
@section('content')
<h1 class="mb-1 text-2xl font-semibold">FAQs</h1>
<p class="mb-4 text-sm text-gray-600">The questions in the website's accordions. Edit the wording and save; it shows on the website at once. To change an answer, open the FAQ page under Pages and use "Find and replace".</p>
<form method="POST" action="{{ route('admin.faqs.update') }}" class="space-y-6">
    @csrf @method('PUT')
    @foreach ($faqs->groupBy('page_path') as $path => $group)
        <section class="a-card">
            <h2 class="mb-3 font-semibold">On <a class="text-brand-primary underline" href="/{{ $path ? $path.'/' : '' }}" target="_blank" rel="noopener">/{{ $path ? $path.'/' : '' }}</a></h2>
            <div class="space-y-2">@foreach ($group as $f)<div><label class="sr-only" for="q{{ $f->id }}">Question {{ $loop->iteration }}</label><input class="a-input" id="q{{ $f->id }}" name="q[{{ $f->id }}]" value="{{ old('q.'.$f->id, $f->question) }}" maxlength="400" required></div>@endforeach</div>
        </section>
    @endforeach
    @if ($faqs->isEmpty())<p class="a-card text-sm">No FAQs imported yet (run <code>php artisan nz:import</code>).</p>@else<button class="a-btn">Save questions</button>@endif
</form>
@endsection
