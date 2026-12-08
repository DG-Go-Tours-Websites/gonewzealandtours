@extends('layouts.admin')
@section('title', 'Edit '.$page->title)
@section('content')
<p class="mb-2 text-sm"><a class="text-brand-primary underline" href="{{ route('admin.pages.index') }}">&larr; All pages</a></p>
<h1 class="mb-1 text-2xl font-semibold">{{ $page->title }}</h1>
<p class="mb-6 text-sm"><a class="text-brand-primary underline" href="{{ $page->url }}" target="_blank" rel="noopener">View on the website: {{ $page->url }} &nearr;</a></p>
<form method="POST" action="{{ route('admin.pages.update', $page) }}" class="space-y-6">
    @csrf @method('PUT')
    <section class="a-card grid gap-4 md:grid-cols-2">
        <div><label class="a-label" for="title">Name in this list</label><input class="a-input" id="title" name="title" value="{{ old('title', $page->title) }}" required></div>
        <div><label class="a-label" for="h1">Main heading on the page</label><input class="a-input" id="h1" name="h1" value="{{ old('h1', $page->h1) }}">
            <p class="mt-1 text-xs text-gray-600">Was: {{ $page->original['h1'] ?? 'not found' }}. Changing it swaps that heading text wherever it stands on its own.</p></div>
        <div><label class="a-label" for="seo_title">SEO title (browser tab and Google)</label><input class="a-input" id="seo_title" name="seo_title" value="{{ old('seo_title', $page->seo_title) }}" maxlength="120"></div>
        <div><label class="a-label" for="meta_description">Meta description</label><textarea class="a-input" id="meta_description" name="meta_description" rows="3" maxlength="400">{{ old('meta_description', $page->meta_description) }}</textarea></div>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="noindex" value="1" @checked(old('noindex', $page->noindex))> Ask search engines not to list this page (noindex)</label>
        @if ($page->path !== '')<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_published" value="1" @checked(old('is_published', $page->is_published))> Page is live (untick to show a 404)</label>@else<input type="hidden" name="is_published" value="1">@endif
    </section>
    @include('admin.partials.replacements', ['row' => $page])
    <button class="a-btn">Save page</button>
</form>
@endsection
