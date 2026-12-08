@extends('layouts.admin')
@section('title', 'Site settings')
@section('content')
<h1 class="mb-4 text-2xl font-semibold">Site settings</h1>
@include('admin.partials.settings-tabs')
<form method="POST" action="{{ route('admin.settings.update') }}" class="space-y-6">
    @csrf @method('PUT')
    <section class="a-card grid gap-4 md:grid-cols-2">
        @foreach ($fields as $key => [$label, $hint])
            <div>
                <label class="a-label" for="{{ $key }}">{{ $label }}</label>
                <input class="a-input" id="{{ $key }}" name="{{ $key }}" value="{{ old($key, $values[$key]) }}">
                @if ($hint)<p class="mt-1 text-xs text-gray-600">{{ $hint }}</p>@endif
            </div>
        @endforeach
    </section>
    <button class="a-btn">Save settings</button>
</form>
<section class="a-card mt-8">
    <h2 class="text-lg font-semibold">Speed</h2>
    <p class="mt-1 text-sm text-gray-600"><strong>Speed up the site</strong> stores the settings, routes and templates ready-made (the same as <code>php artisan optimize</code>). <strong>Clear caches</strong> undoes it.</p>
    <form method="POST" action="{{ route('admin.settings.caches') }}" class="mt-4 flex flex-wrap gap-3">
        @csrf
        <button name="action" value="build" class="a-btn">Speed up the site</button>
        <button name="action" value="clear" class="a-btn" style="background:#6b7280">Clear caches</button>
    </form>
</section>
@endsection
