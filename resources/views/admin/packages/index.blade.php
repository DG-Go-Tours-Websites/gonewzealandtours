@extends('layouts.admin')
@section('title', 'Packages')
@section('content')
<div class="mb-4 flex flex-wrap items-center justify-between gap-2">
    <h1 class="text-2xl font-semibold">Packages</h1>
    <a class="a-btn" href="{{ route('admin.packages.create') }}">Add a package</a>
</div>
<form method="get" class="mb-4 flex gap-2"><label class="sr-only" for="q">Search packages</label><input class="a-input max-w-sm" id="q" name="q" value="{{ request('q') }}" placeholder="Search title"><button class="a-btn">Search</button></form>
<div class="a-card overflow-x-auto p-0">
    <table class="a-table">
        <thead><tr><th>Title</th><th>Duration</th><th>Address</th><th>On the website</th><th>Actions</th></tr></thead>
        <tbody>
        @foreach ($packages as $p)
            <tr>
                <td><a class="font-medium text-brand-primary underline" href="{{ route('admin.packages.edit', $p) }}">{{ $p->title }}</a>@if ($p->template_slug)<span class="ml-1 text-xs text-gray-600">(added here)</span>@endif</td>
                <td>{{ $p->duration ?: '—' }}</td>
                <td><a class="text-gray-600 underline" href="{{ $p->url }}" target="_blank" rel="noopener">{{ $p->url }}</a></td>
                <td>{{ $p->is_published ? 'Live' : 'Hidden' }}</td>
                <td class="whitespace-nowrap">
                    <a class="a-btn !py-1" href="{{ route('admin.content.edit', ['p' => 'package/'.$p->slug]) }}">Edit content</a> <a class="a-btn-ghost !py-1" href="{{ route('admin.packages.edit', $p) }}">Details &amp; SEO</a>
                    <button class="a-btn-ghost !py-1" form="t-{{ $p->id }}">{{ $p->is_published ? 'Hide' : 'Show' }}</button>
                    @if ($p->template_slug)<button class="a-btn-danger !py-1" form="x-{{ $p->id }}" onclick="return confirm('Move this package to the Trash?')">Delete</button>@endif
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
@foreach ($packages as $p)
    <form id="t-{{ $p->id }}" method="POST" action="{{ route('admin.packages.toggle', $p) }}">@csrf</form>
    @if ($p->template_slug)<form id="x-{{ $p->id }}" method="POST" action="{{ route('admin.packages.destroy', $p) }}">@csrf @method('DELETE')</form>@endif
@endforeach
@endsection
