@extends('layouts.admin')
@section('title', $package->exists ? 'Edit '.$package->title : 'Add a package')
@section('content')
<p class="mb-2 text-sm"><a class="text-brand-primary underline" href="{{ route('admin.packages.index') }}">&larr; All packages</a></p>
<h1 class="mb-1 text-2xl font-semibold">{{ $package->exists ? $package->title : 'Add a package' }}</h1>
@if ($package->exists)<p class="mb-6 text-sm"><a class="text-brand-primary underline" href="{{ $package->url }}" target="_blank" rel="noopener">View on the website: {{ $package->url }} &nearr;</a></p>@endif
<form method="POST" enctype="multipart/form-data" action="{{ $package->exists ? route('admin.packages.update', $package) : route('admin.packages.store') }}" class="space-y-6">
    @csrf @if ($package->exists) @method('PUT') @endif
    <section class="a-card grid gap-4 md:grid-cols-2">
        <div><label class="a-label" for="title">Package title</label><input class="a-input" id="title" name="title" value="{{ old('title', $package->title) }}" required>
            @if ($package->exists)<p class="mt-1 text-xs text-gray-600">Was: {{ $package->original['title'] ?? $package->title }}. Changing it updates the heading, the cards and the menus.</p>@endif</div>
        <div><label class="a-label" for="duration">Duration text</label><input class="a-input" id="duration" name="duration" value="{{ old('duration', $package->duration) }}" placeholder="e.g. 10 Days / 9 Nights">
            @if ($package->exists && ($package->original['duration'] ?? null))<p class="mt-1 text-xs text-gray-600">Was: {{ $package->original['duration'] }}</p>@endif</div>
        @unless ($package->exists)
            <div><label class="a-label" for="slug">Web address (optional)</label><input class="a-input" id="slug" name="slug" value="{{ old('slug') }}" placeholder="made from the title"><p class="mt-1 text-xs text-gray-600">/package/<em>this-text</em>/</p></div>
            <div><label class="a-label" for="template_slug">Use the layout of</label>
                <select class="a-input" id="template_slug" name="template_slug" required>@foreach ($templates as $t)<option value="{{ $t->slug }}" @selected(old('template_slug') === $t->slug)>{{ $t->title }}</option>@endforeach</select>
                <p class="mt-1 text-xs text-gray-600">The new package shows this saved page (itinerary and all) with your title; use "Find and replace" to change its text.</p></div>
        @endunless
        <div><label class="a-label" for="seo_title">SEO title</label><input class="a-input" id="seo_title" name="seo_title" value="{{ old('seo_title', $package->seo_title) }}" maxlength="120"></div>
        <div class="md:col-span-2"><label class="a-label" for="meta_description">Meta description</label><textarea class="a-input" id="meta_description" name="meta_description" rows="3" maxlength="400">{{ old('meta_description', $package->meta_description) }}</textarea></div>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_published" value="1" @checked(old('is_published', $package->is_published))> Live on the website (untick to hide it everywhere)</label>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="noindex" value="1" @checked(old('noindex', $package->noindex))> Ask search engines not to list this page (noindex)</label>
    </section>
    @include('admin.partials.replacements', ['row' => $package])
    <button class="a-btn">{{ $package->exists ? 'Save package' : 'Add package' }}</button>
</form>
@endsection
