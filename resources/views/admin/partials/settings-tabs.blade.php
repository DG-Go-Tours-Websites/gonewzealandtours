<nav class="mb-6 flex gap-1 border-b border-gray-300" aria-label="Settings tabs">
    @foreach ([['General', 'admin.settings.edit'], ['Integrations (reCAPTCHA & GoHighLevel)', 'admin.settings.integrations'], ['Login security', 'admin.settings.security']] as [$label, $route])
        <a href="{{ route($route) }}" @if (request()->routeIs($route)) aria-current="page" @endif
           class="-mb-px rounded-t border border-b-0 px-4 py-2 text-sm font-medium {{ request()->routeIs($route) ? 'border-gray-300 bg-white text-brand-navy' : 'border-transparent text-gray-600 hover:text-brand-primary' }}">{{ $label }}</a>
    @endforeach
</nav>
