<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Admin') | {{ $site['brand'] }}</title>
    <link rel="stylesheet" href="/admin-assets/admin.css?v={{ @filemtime(public_path('admin-assets/admin.css')) }}">
    <link rel="stylesheet" href="/admin-assets/admin-theme.css?v={{ @filemtime(public_path('admin-assets/admin-theme.css')) }}">
    <script src="/admin-assets/admin.js?v={{ @filemtime(public_path('admin-assets/admin.js')) }}" defer></script>
</head>
<body class="nz-admin bg-gray-50 text-brand-ink" x-data="{ nav: false }">
@php
    $links = [
        ['Dashboard', route('admin.dashboard'), 'admin.dashboard'],
        ['Enquiries', route('admin.enquiries.index'), 'admin.enquiries.*'],
        ['Packages', route('admin.packages.index'), 'admin.packages.*'],
        ['Tour types', route('admin.pages.index', ['kind' => 'tour_type']), null, 'tour_type'],
        ['Destinations', route('admin.pages.index', ['kind' => 'location']), null, 'location'],
        ['Quiz', route('admin.quiz.index'), 'admin.quiz.*'],
        ['Pages', route('admin.pages.index'), 'admin.pages.*'],
        ['Testimonials', route('admin.testimonials.index'), 'admin.testimonials.*'],
        ['Media', route('admin.media.index'), 'admin.media.*'],
        ['FAQs', route('admin.faqs.index'), 'admin.faqs.*'],
        ['Site settings', route('admin.settings.edit'), 'admin.settings.*'],
        ['Admin users', route('admin.users.index'), 'admin.users.*'],
        ['History', route('admin.history.index'), 'admin.history.*'],
        ['Trash', route('admin.trash.index'), 'admin.trash.*'],
    ];
@endphp
<div class="min-h-screen lg:flex">
    <aside class="bg-brand-navy text-white lg:w-60 lg:shrink-0">
        <div class="flex items-center justify-between px-4 py-3">
            <a href="{{ route('admin.dashboard') }}"><span class="nz-brand">{{ $site['brand'] }}</span><small>Admin</small></a>
            <button type="button" class="p-2 lg:hidden" @click="nav = !nav" :aria-expanded="nav" aria-label="Toggle menu">&#9776;</button>
        </div>
        <nav :class="nav ? '' : 'hidden lg:block'" class="px-2 pb-4" aria-label="Admin">
            @foreach ($links as $link)
                @php [$label, $url, $pattern, $kind] = array_pad($link, 4, null); @endphp
                @php $kindNow = request()->query('kind') ?: (request()->routeIs('admin.pages.edit', 'admin.pages.update') ? optional(request()->route('page'))->kind : null); $on = $kind ? (request()->routeIs('admin.pages.*') && $kindNow === $kind) : ($pattern === 'admin.pages.*' ? (request()->routeIs('admin.pages.*') && ! in_array($kindNow, ['tour_type', 'location'], true)) : request()->routeIs($pattern)); @endphp
                <a href="{{ $url }}" class="block rounded px-3 py-2 text-sm hover:bg-white/10 {{ $on ? 'bg-white/15 font-medium' : '' }}">{{ $label }}</a>
            @endforeach
            <a href="/" target="_blank" rel="noopener" class="mt-2 block rounded px-3 py-2 text-sm text-white/80 hover:bg-white/10">View website &nearr;</a>
            <form method="POST" action="{{ route('admin.logout') }}" class="mt-2">@csrf
                <button class="w-full rounded px-3 py-2 text-left text-sm text-white/80 hover:bg-white/10">Log out</button>
            </form>
        </nav>
    </aside>
    <main class="min-w-0 flex-1 p-4 lg:p-8">
        @if (session('status'))<div class="mb-4 rounded border border-green-300 bg-green-50 p-3 text-sm text-green-900" role="status">{{ session('status') }}</div>@endif
        @if ($errors->any())
            <div class="mb-4 rounded border border-red-300 bg-red-50 p-3 text-sm text-red-900" role="alert">
                <p class="font-medium">Please fix the following:</p>
                <ul class="list-disc pl-5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        @endif
        @yield('content')
    </main>
</div>
@if (auth('admin')->check() && ($idle = \App\Http\Middleware\AdminIdleTimeout::minutes()) > 0)
<form id="nz-idle-out" method="POST" action="{{ route('admin.logout') }}" hidden>@csrf</form>
<script>(function(){var ms={{ $idle }}*60000,t;function r(){clearTimeout(t);t=setTimeout(function(){document.getElementById('nz-idle-out').submit();},ms);}['click','keydown','mousemove','scroll','touchstart'].forEach(function(e){addEventListener(e,r,{passive:true});});r();})();</script>
@endif
</body>
</html>
