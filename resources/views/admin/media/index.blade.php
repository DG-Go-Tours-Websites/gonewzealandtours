@extends('layouts.admin')
@section('title', 'Media')
@section('content')
<h1 class="mb-4 text-2xl font-semibold">Media</h1>
<form method="POST" action="{{ route('admin.media.store') }}" enctype="multipart/form-data" class="a-card mb-4 grid gap-3 md:grid-cols-[1fr_1fr_auto] md:items-end">
    @csrf
    <div><label class="a-label" for="files">Images (JPG, PNG or WebP, up to 6 MB each)</label><input class="a-input" id="files" type="file" name="files[]" accept="image/jpeg,image/png,image/webp" multiple required></div>
    <div><label class="a-label" for="alt">Description for screen readers (optional)</label><input class="a-input" id="alt" name="alt" maxlength="200"></div>
    <button class="a-btn">Upload</button>
</form>
<form method="POST" action="{{ route('admin.media.import') }}" class="mb-4 flex flex-wrap items-center gap-3">@csrf<button class="a-btn-ghost">Add existing images</button><span class="text-sm text-gray-600">Lists the website's pictures and anything uploaded before this screen existed. Safe to press again.</span></form>
<form method="GET" class="mb-4 flex gap-2"><label class="sr-only" for="q">Search</label><input class="a-input" id="q" name="q" value="{{ $q }}" placeholder="Search by file name or description"><button class="a-btn-ghost">Search</button></form>
@if ($items->isEmpty())
    <p class="a-card text-sm text-gray-600">No images yet. Images uploaded anywhere in the admin (content, packages, testimonials) appear here.</p>
@else
<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
    @foreach ($items as $m)
        @php $url = $m->url(); $thumb = $m->thumbUrl(); @endphp
        <div class="a-card !p-3">
            <a href="{{ $url }}" target="_blank" rel="noopener"><img src="{{ $thumb }}" alt="{{ $m->alt }}" loading="lazy" class="mb-2 h-36 w-full rounded object-cover"></a>
            <p class="mb-2 text-xs text-gray-600">{{ $m->width }} &times; {{ $m->height }} &middot; {{ $m->created_at?->format('j M Y') }}</p>
            <form method="POST" action="{{ route('admin.media.update', $m) }}" class="space-y-2">@csrf @method('PUT')
                <label class="a-label" for="alt{{ $m->id }}">Description</label>
                <input class="a-input" id="alt{{ $m->id }}" name="alt" value="{{ $m->alt }}" maxlength="200">
                <label class="a-label" for="credit{{ $m->id }}">Credit</label>
                <input class="a-input" id="credit{{ $m->id }}" name="credit" value="{{ $m->credit }}" maxlength="200">
                <button class="a-btn-ghost !py-1">Save</button>
            </form>
            <input class="a-input mt-2 text-xs" readonly value="{{ $url }}" aria-label="Image address" onfocus="this.select()">
            <form method="POST" action="{{ route('admin.media.destroy', $m) }}" class="mt-2" onsubmit="return confirm('{{ $m->isSite() ? 'Take this picture off the list? The picture itself stays on the website.' : 'Delete this image for good? Any page using it will lose its picture.' }}')">@csrf @method('DELETE')<button class="a-btn-danger !py-1">{{ $m->isSite() ? 'Remove from list' : 'Delete' }}</button></form>
        </div>
    @endforeach
</div>
<div class="mt-4">{{ $items->links() }}</div>
@endif
@endsection
