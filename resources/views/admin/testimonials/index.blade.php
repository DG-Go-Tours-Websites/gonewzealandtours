@extends('layouts.admin')
@section('title', 'Testimonials')
@section('content')
<h1 class="mb-1 text-2xl font-semibold">Testimonials</h1>
<p class="mb-2 text-sm text-gray-600">The reviews in the reviews section of the website (home, About Us, Testimonials, self drive, chauffeur driven, coach tours and other pages). Changes are live at once.</p>
<p class="mb-4 text-sm"><strong>Layout:</strong> with {{ $sliderFrom - 1 }} reviews or fewer on a page they show as a centred row of cards, with no slider. With {{ $sliderFrom }} or more they show as a slider with arrows. Right now <strong>{{ $liveCount }}</strong> {{ $liveCount === 1 ? 'review is' : 'reviews are' }} published.</p>

<section class="a-card mb-6" aria-labelledby="add-h">
    <h2 id="add-h" class="mb-3 text-lg font-semibold">Add a review</h2>
    <form method="POST" action="{{ route('admin.testimonials.store') }}" enctype="multipart/form-data" class="grid gap-3 md:grid-cols-3">
        @csrf
        <div><label class="a-label" for="new-name">Name</label><input class="a-input" id="new-name" name="name" value="{{ old('name') }}" maxlength="150" required></div>
        <div><label class="a-label" for="new-when">When (e.g. 3 days ago)</label><input class="a-input" id="new-when" name="when_text" value="{{ old('when_text') }}" maxlength="100"></div>
        <div><label class="a-label" for="new-label">Label under the review</label><input class="a-input" id="new-label" name="source_label" value="{{ old('source_label', 'See it on Google') }}" maxlength="60"><p class="mt-1 text-xs text-gray-500">Leave empty to show no label. Only use "See it on Google" for a real Google review.</p></div>
        <div class="md:col-span-3"><label class="a-label" for="new-quote">Review</label><textarea class="a-input" id="new-quote" name="quote" rows="3" maxlength="2000" required>{{ old('quote') }}</textarea></div>
        <div><label class="a-label" for="new-photo">Photo (optional)</label><input class="a-input" id="new-photo" type="file" name="photo" accept="image/jpeg,image/png,image/webp"><p class="mt-1 text-xs text-gray-500">Without a photo the cards show the person's initials.</p></div>
        <div class="flex items-end"><label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_published" value="1" checked> Publish now</label></div>
        <div class="flex items-end justify-end"><button class="a-btn">Add review</button></div>
    </form>
</section>

<h2 class="mb-2 text-lg font-semibold">All reviews ({{ $total }})</h2>
<form method="get" class="mb-4 flex gap-2"><label class="sr-only" for="q">Search reviews</label><input class="a-input max-w-sm" id="q" name="q" value="{{ $q }}" placeholder="Search name or review"><button class="a-btn-ghost">Search</button>@if ($q !== '')<a class="a-btn-ghost" href="{{ route('admin.testimonials.index') }}">Clear</a>@endif</form>
@if ($rows->hasPages())<p class="mb-2 text-sm text-gray-600">Showing {{ $rows->firstItem() }}–{{ $rows->lastItem() }} of {{ $rows->total() }}. Save before moving to another page: only the reviews on this page are saved.</p>@endif
<form method="POST" action="{{ route('admin.testimonials.update') }}" enctype="multipart/form-data" class="space-y-4">
    @csrf @method('PUT')
    @forelse ($rows as $t)
        <section class="a-card grid gap-3 md:grid-cols-3" aria-label="Review by {{ $t->name }}">
            <div><label class="a-label" for="n{{ $t->id }}">Name</label><input class="a-input" id="n{{ $t->id }}" name="name[{{ $t->id }}]" value="{{ old('name.'.$t->id, $t->name) }}" maxlength="150" required></div>
            <div><label class="a-label" for="w{{ $t->id }}">When (e.g. 3 days ago)</label><input class="a-input" id="w{{ $t->id }}" name="when[{{ $t->id }}]" value="{{ old('when.'.$t->id, $t->when_text) }}" maxlength="100"></div>
            <div><label class="a-label" for="l{{ $t->id }}">Label under the review</label><input class="a-input" id="l{{ $t->id }}" name="label[{{ $t->id }}]" value="{{ old('label.'.$t->id, $t->source_label) }}" maxlength="60"></div>
            <div class="md:col-span-3"><label class="a-label" for="q{{ $t->id }}">Review</label><textarea class="a-input" id="q{{ $t->id }}" name="quote[{{ $t->id }}]" rows="3" maxlength="2000" required>{{ old('quote.'.$t->id, $t->quote) }}</textarea></div>
            <div class="flex items-center gap-3">
                @if ($t->avatar)<img src="{{ $t->avatar }}" alt="" class="h-10 w-10 rounded-full object-cover">@endif
                <div><label class="a-label" for="p{{ $t->id }}">Photo</label><input class="a-input" id="p{{ $t->id }}" type="file" name="photo[{{ $t->id }}]" accept="image/jpeg,image/png,image/webp"></div>
            </div>
            <div class="space-y-1 text-sm">
                <label class="flex items-center gap-2"><input type="checkbox" name="published[{{ $t->id }}]" value="1" @checked($t->is_published)> Published</label>
                @if ($t->pages !== null)
                    <label class="flex items-center gap-2"><input type="checkbox" name="all_pages[{{ $t->id }}]" value="1"> Show on every page with reviews</label>
                    <p class="text-xs text-gray-500">Now only on: {{ collect($t->pages)->map(fn ($p) => $p === '' ? 'Home' : $p)->take(4)->implode(', ') }}{{ count($t->pages) > 4 ? ' and '.(count($t->pages) - 4).' more' : '' }}</p>
                @else
                    <p class="text-xs text-gray-500">Shown on every page with reviews.</p>
                @endif
            </div>
            <div class="flex items-end justify-between gap-3">
                <div><label class="a-label" for="o{{ $t->id }}">Order</label><input class="a-input w-24" id="o{{ $t->id }}" type="number" min="0" name="order[{{ $t->id }}]" value="{{ old('order.'.$t->id, $t->sort_order) }}"></div>
                <button type="submit" class="a-btn-ghost" form="del-{{ $t->id }}" onclick="return confirm('Delete the review by {{ addslashes($t->name) }}?')">Delete</button>
            </div>
        </section>
    @empty<p class="a-card text-sm">{{ $q !== '' ? 'No reviews match that search.' : 'No reviews yet. Add the first one above.' }}</p>@endforelse
    @if ($rows->count())<button class="a-btn">Save testimonials</button>@endif
</form>
<nav class="mt-4" aria-label="Reviews pages">{{ $rows->links() }}</nav>
@foreach ($rows as $t)
    <form id="del-{{ $t->id }}" method="POST" action="{{ route('admin.testimonials.destroy', $t) }}" class="hidden">@csrf @method('DELETE')</form>
@endforeach
@endsection
