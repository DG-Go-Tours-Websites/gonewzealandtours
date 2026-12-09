@extends('layouts.admin')
@section('title', 'Pages')
@section('content')
<h1 class="mb-4 text-2xl font-semibold">{{ $kind && isset($kinds[$kind]) ? $kinds[$kind] : 'Pages' }}</h1>
<nav class="mb-4 flex flex-wrap gap-1" aria-label="Page types">
    <a class="a-btn-ghost {{ $kind ? '' : '!bg-brand-tint' }}" href="{{ route('admin.pages.index') }}">All</a>
    @foreach ($kinds as $k => $label)<a class="a-btn-ghost {{ $kind === $k ? '!bg-brand-tint' : '' }}" href="{{ route('admin.pages.index', ['kind' => $k]) }}">{{ $label }}</a>@endforeach
</nav>
<form method="get" class="mb-4 flex gap-2">@if ($kind)<input type="hidden" name="kind" value="{{ $kind }}">@endif<label class="sr-only" for="q">Search pages</label><input class="a-input max-w-sm" id="q" name="q" value="{{ request('q') }}" placeholder="Search title or address"><button class="a-btn">Search</button></form>
<div class="a-card overflow-x-auto p-0">
    <table class="a-table">
        <thead><tr><th>Title</th><th>Address</th><th>Type</th><th>On the website</th><th></th></tr></thead>
        <tbody>
        @foreach ($pages as $p)
            <tr>
                <td><a class="font-medium text-brand-primary underline" href="{{ route('admin.pages.edit', $p) }}">{{ $p->title }}</a></td>
                <td><a class="text-gray-600 underline" href="{{ $p->url }}" target="_blank" rel="noopener">{{ $p->url }}</a></td>
                <td>{{ $kinds[$p->kind] ?? $p->kind }}</td>
                <td>{{ $p->is_published ? 'Live' : 'Switched off' }}</td>
                <td class="whitespace-nowrap"><a class="a-btn !py-1" href="{{ route('admin.content.edit', ['p' => $p->path]) }}">Edit content</a> <a class="a-btn-ghost !py-1" href="{{ route('admin.pages.edit', $p) }}">SEO &amp; settings</a>
                    @if ($p->path !== '')<form method="POST" action="{{ route('admin.pages.toggle', $p) }}" class="inline">@csrf<button class="a-btn-ghost !py-1">{{ $p->is_published ? 'Switch off' : 'Switch on' }}</button></form>@endif</td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
<p class="mt-3 text-sm text-gray-600">{{ $pages->count() }} pages. Package pages are under Packages. The menu and footer are on every page: <a class="text-brand-primary underline" href="{{ route('admin.content.edit', ['p' => '', 'section' => 'header']) }}">edit the header &amp; menu</a> or <a class="text-brand-primary underline" href="{{ route('admin.content.edit', ['p' => '', 'section' => 'footer']) }}">the footer</a>.</p>
@endsection
