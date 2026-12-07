{{-- 10b. PARTNERS: sister travel brands, scrolling logo strip (logos in public/images/partners) --}}
@php
    // The partner logos shown on gonewzealandtours.com (source uploads; names as published there)
    $partners = collect([
        '2025/09/Go-Irish-Tours-Logo-min-1-1-1-2-2-1.png', '2025/09/gold-logo-1-2.png', '2025/09/Go-Irish-Tours-Logo-min-1-1-1-2-1.png', '2025/09/Layer_1-3.png',
        '2025/09/Go-Irish-Tours-Logo-min-1-1-1-2-3-1.png', '2025/09/logo.png', '2025/09/Go-Irish-Tours-Logo-min-1-1-1-2-3.png', '2026/04/grt-white.png', '2026/05/white-logo.webp',
    ])->map(fn ($r) => \App\Models\Media::bySource('src:'.$r))->filter()->values();
@endphp
@php $light = $light ?? false; @endphp
<section class="relative {{ $light ? 'bg-white text-brand-navy' : ($bg ?? 'bg-brand-navy').' text-white' }} py-14 sm:py-16" aria-labelledby="partners-title">
    <div class="container-x grid gap-10 lg:grid-cols-[minmax(0,26rem)_1fr] lg:items-center">
        <div class="lg:border-r {{ $light ? 'lg:border-brand-navy/15' : 'lg:border-white/15' }} lg:pr-10">
            <p class="eyebrow {{ $light ? 'text-brand-red-dark' : 'text-brand-gold' }}">Our trusted global travel partners</p>
            <h2 id="partners-title" class="mt-4 {{ $light ? 'text-brand-navy' : 'text-white' }}">Our Partners</h2>
            <span class="flag-rule" aria-hidden="true"></span>
            <p class="mt-5 text-base sm:text-lg {{ $light ? 'text-ink-soft' : 'text-white/85' }}">Specialist travel brands, each an expert in its own region, working together to craft journeys worth remembering.</p>
        </div>
        <div class="min-w-0 overflow-hidden ">
        <div class="marquee [mask-image:linear-gradient(to_right,transparent,#000_8%,#000_92%,transparent)]" aria-label="Our partner travel brands">
            <div class="marquee-track items-center gap-14 pr-14" style="animation-duration: 40s">
                @foreach([false, true] as $dup)
                    @foreach($partners as $m)
                        <x-picture :path="$m->path" alt="" sizes="12rem" class="h-12 sm:h-14 w-auto max-w-none shrink-0 opacity-90 hover:opacity-100 transition"/>
                    @endforeach
                @endforeach
            </div>
        </div>
        </div>
    </div>
</section>
