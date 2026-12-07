@extends('layouts.app')

{{-- Home page copied from gonewzealandtours.com (text, section order and images, 2026-12-07): stat pills + survey hero, Google badge, four value points,
     "Explore New Zealand", special offers, "The Perfect Way to Explore New Zealand" (3 cards), "Why Choose Go New Zealand Tours?", "Top All-Inclusive Tours"
     (3 package groups), "Embark on Your Next Adventure" counters, testimonials, gallery, payments, newsletter, articles, partners. --}}
@php
    $img = fn (string $ref) => \App\Models\Media::bySource('src:'.$ref);
    $hero = $img('2025/10/Header-Image-4.webp');
    $bySlug = $packages->keyBy('slug');
    $groups = [
        ['self-drive', 'Self-Drive Tours Packages', 'Enjoy Freedom & Flexibility', '2025/12/homepage-seldrive-1-6932d1cd39bae-1.webp', [
            'legends-of-the-long-white-cloud-a-14-day-self-drive-journey', '12-day-north-south-island-highlights', 'south-island-signature-circuit',
            'pure-south-island-discovery', 'southern-alps-signature-journey', 'majestic-south-10-day-highlights-of-the-south-island-self-drive']],
        ['chauffeur-driven', 'Chauffeur Driven Packages', 'Enjoy Comfort & Luxury', '2025/12/home-chauffuer-image.webp', [
            'aotearoa-elegance-8-day-chauffeur-escape', 'two-islands-one-journey-14-day-private-chauffeur-adventure', 'across-aotearoa-12-day-private-chauffeur-discovery',
            '14-day-northbound-chauffeur-discovery', 'coast-to-glaciers-9-day-private-chauffeur-journey', 'alpine-coastline-majesty-12-day-chauffeur-journey']],
        ['coach-tours', 'Coach Tours Packages', 'Expertly Guided Journeys', '2025/12/home-coach-image-6932d28720a53-1-6932d2f022bcf.webp', [
            '17-day-new-zealand-festive-journey', '9-day-north-island-discovery-tour', '14-day-south-island-in-depth',
            'across-both-islands-19-day-new-zealand-coach-journey', '16-day-new-zealand-highlights-journey', '11-day-south-island-christmas-journey']],
    ];
    $ways = [
        ['self-drive', 'Self Drive', '2025/11/gonz-selfdrive.png', '24 reviews', 'For independent travelers, our self-drive tours are the ideal choice. Enjoy a personalized itinerary, your own rental car, and pre-booked accommodations for a seamless adventure.'],
        ['chauffeur-driven', 'Chauffeur Driven', '2025/11/gonz-chaeffeur.webp', '28 reviews', 'For those who crave comfort and luxury, our chauffeur-driven tours provide a stress-free way to explore New Zealand. Sit back, relax, and let us take care of everything.'],
        ['coach-tours', 'Coach Tours', '2025/11/gonz-coachtours.webp', '25 reviews', 'Perfect for those who prefer to unwind and let someone else take the wheel. Travel in comfort on modern, air-conditioned coaches, with professional drivers handling the details.'],
    ];
    $why = [['icon-7', 'Curated Journeys', 'Every tour showcases New Zealand’s best, from hidden gems to iconic landmarks.'],
            ['icon-6', 'Local Insights', 'Our guides offer authentic tips, cultural insights, and local experiences for a richer journey.'],
            ['icon-5', 'Tailored for You', 'We offer packages to suit every style, whether it’s luxury, adventure, or budget-friendly.'],
            ['icon-4', 'Value for All Budgets', 'Affordable, mid-range, and luxury options ensure everyone can explore New Zealand.'],
            ['icon-1', 'Hassle-Free Travel', 'From transport to meals, we handle all the details for a stress-free experience.'],
            ['icon-2', 'Memories to Last', 'Create unforgettable moments with breathtaking landscapes and thrilling activities.'],
            ['icon-3', '24/7 Support', 'Our team is always available to assist you, ensuring a smooth and enjoyable trip.']];
    $gallery = [['Milford-Sound.webp', 'Milford Sound'], ['Bay-of-Islands.webp', 'Bay of Islands'], ['Rotorua.webp', 'Rotorua Geothermal Parks'],
                ['Queenstown.webp', 'Queenstown'], ['Mount-Cook-National-Park.webp', 'Mount Cook / Aoraki'], ['Tongariro-National-Park.png', 'Lake Tekapo']];
    $ticker = collect($groups[0][4])->map(fn ($s) => $bySlug[$s]->title ?? null)->filter()->take(5)->implode(' • ');
@endphp

@if($hero)
    @push('head')
        <link rel="preload" as="image" href="{{ $hero->url(1280) }}" imagesrcset="{{ $hero->srcset() }}" imagesizes="100vw" fetchpriority="high">
    @endpush
@endif

@section('content')
{{-- 1. HERO: stat pills, headline, the survey, Google badge, package ticker --}}
<section class="relative isolate flex overflow-hidden pb-10 pt-[5.25rem] text-center text-white sm:min-h-[100svh] sm:items-center sm:pb-14 sm:pt-36 lg:pt-40" aria-labelledby="hero-title">
    @if($hero)<x-picture :path="$hero->path" priority hires sizes="100vw" class="absolute inset-0 -z-20 h-full w-full object-cover"/>@endif
    <div class="absolute inset-0 -z-10 bg-[#0f2230]/60" aria-hidden="true"></div>
    <div class="container-x max-w-6xl">
        <ul class="mx-auto flex flex-wrap items-center justify-center gap-x-6 gap-y-2 text-[0.72rem] font-bold uppercase tracking-wide max-sm:text-[0.6rem]">
            <li>120 New Zealand Locations</li><li class="border-l border-white/30 pl-6">89 Private Tours</li><li class="border-l border-white/30 pl-6">15 Professional Guides</li>
        </ul>
        <h1 id="hero-title" class="mt-5 text-[1.6rem] font-extrabold uppercase leading-[1.08] tracking-tight sm:text-5xl lg:text-[3.6rem]">
            Find the best value vacation
            <span class="mt-1 block font-normal italic"><span class="underline decoration-brand-red decoration-2 underline-offset-[0.2em]">Trip to New Zealand</span></span>
        </h1>
        <p class="mx-auto mt-3 max-w-xs text-[0.9rem] font-extrabold italic leading-snug sm:mt-6 sm:max-w-none sm:text-xl">Complete the Survey Below for<br class="max-sm:hidden"> Exclusive Access to Our Top Package Deals</p>
        <p class="mt-4 text-sm font-bold uppercase tracking-wide sm:text-base">Search 100s of deals now</p>
        <div class="mx-auto mt-4 max-w-2xl text-left sm:mt-5"><x-hero-survey/></div>
        <p class="mt-6 inline-flex items-center gap-2 text-sm font-bold"><x-icon name="star" class="size-4 text-brand-gold"/> Excellent • {{ $site['google_reviews_count'] ?: '182' }}+ reviews</p>
        @if($ticker)<p class="mx-auto mt-3 hidden max-w-4xl text-[0.72rem] text-white/85 sm:block">{{ $ticker }}</p>@endif
    </div>
</section>

{{-- 2. VALUE POINTS --}}
@include('partials.nz.values')

{{-- 3. EXPLORE NEW ZEALAND + 4. SPECIAL OFFERS --}}
<section class="bg-white py-16 lg:py-24" aria-labelledby="explore-title">
    <div class="container-x grid items-center gap-10 lg:grid-cols-2 lg:gap-16">
        <div class="relative aspect-[4/3] overflow-hidden">
            @if($m = $img('2025/10/2nd-Featured-Image.webp'))<x-picture :path="$m->path" sizes="(min-width: 1024px) 42rem, 100vw" class="h-full w-full object-cover"/>@endif
        </div>
        <div class="text-center lg:text-left">
            <h2 id="explore-title" class="gst-h2">Explore New Zealand: A World of Discovery Awaits</h2>
            <p class="mt-6 text-[0.95rem] leading-relaxed text-ink-soft">A journey through New Zealand is more than a vacation; it’s an opportunity to immerse yourself in a land where nature, adventure, and culture come together. At Go New Zealand Tours, we believe every traveller deserves an experience that feels personal and inspiring. Our tours are designed to capture the essence of this extraordinary country, creating memories you’ll carry long after your trip ends.</p>
            <button type="button" class="btn-pill mt-8" @click="$store.modal.show()">Get Quote Now!</button>
        </div>
    </div>
</section>
@include('partials.nz.offer')

{{-- 5. THE PERFECT WAY TO EXPLORE NEW ZEALAND --}}
<section class="bg-white py-16 lg:py-24" aria-labelledby="way-title">
    <div class="container-x max-w-[1438px]">
        <div class="mx-auto max-w-3xl text-center">
            <h2 id="way-title" class="gst-h2">The Perfect Way to Explore New Zealand</h2>
            <p class="mt-5 text-[0.95rem] leading-relaxed text-ink-soft">At Go New Zealand Tours, we offer three incredible ways to experience the beauty of New Zealand, making it easy for you and your loved ones to travel your way:</p>
        </div>
        <div data-carousel="md" class="-mx-4 mt-12 flex snap-x snap-mandatory gap-5 overflow-x-auto px-4 pb-4 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden md:mx-auto md:grid md:max-w-none md:grid-cols-3 md:overflow-visible md:px-0">
            @foreach($ways as [$slug, $name, $ref, $reviews, $text])
                <article class="flex w-[85%] shrink-0 snap-center flex-col bg-brand-navy text-white shadow-xl md:w-auto">
                    <div class="relative h-56 overflow-hidden xl:h-[17rem]">
                        @if($m = $img($ref))<x-picture :path="$m->path" sizes="(min-width: 1280px) 29rem, (min-width: 768px) 33vw, 100vw" class="h-full w-full object-cover"/>@endif
                        <span class="absolute inset-x-0 bottom-0 h-2/3 bg-gradient-to-t from-brand-navy to-transparent"></span>
                        <div class="absolute inset-x-5 bottom-4"><span class="block text-xl font-bold leading-tight">{{ $name }}</span><span class="block text-[0.7rem] text-white/80">Custom Built Itinerary · ★ {{ $reviews }}</span></div>
                    </div>
                    <div class="flex flex-1 flex-col border-t border-white/15 p-5">
                        <p class="text-[0.85rem] leading-relaxed text-white/90">{{ $text }}</p>
                        <a href="{{ route('tours.show', $slug) }}" class="mt-4 inline-flex items-center gap-1.5 text-[0.8rem] font-bold hover:text-brand-gold">More Info <span class="sr-only">about {{ $name }}</span><x-icon name="arrow-right" class="size-3.5"/></a>
                        <div class="mt-auto grid grid-cols-2 gap-3 pt-5">
                            <button type="button" class="btn-box red" data-title="Get a quote: {{ $name }}" data-prefill="Interested in: {{ $name }}." @click="$store.modal.show({form:'package_quote', ...$el.dataset})">Get a Quote</button>
                            <button type="button" class="btn-box ghost" data-title="Ask us a question" data-prefill="Question about {{ $name }}: " @click="$store.modal.show({form:'package_question', ...$el.dataset})">Ask Us A Question</button>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>

{{-- 6. WHY CHOOSE GO NEW ZEALAND TOURS? --}}
@php $whyBg = $img('2025/09/frame-1000008860-1-68c4176f9a699.webp'); @endphp
<section class="relative isolate overflow-hidden bg-brand-navy py-16 text-white lg:py-24" aria-labelledby="why-title">
    @if($whyBg)<x-picture :path="$whyBg->path" alt="" sizes="100vw" class="absolute inset-0 -z-20 h-full w-full object-cover"/>@endif
    <div class="absolute inset-0 -z-10 bg-brand-navy-dark/70" aria-hidden="true"></div>
    <div class="container-x">
        <h2 id="why-title" class="gst-h2 text-center !text-white">Why Choose Go New Zealand Tours?</h2>
        <div class="mt-12 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
            @foreach($why as [$icon, $t, $s])
                <div class="rounded-lg border border-white/20 bg-white/5 p-6">
                    @if($m = $img('2025/09/'.$icon.'.png'))<x-picture :path="$m->path" alt="" sizes="3.5rem" class="size-12 object-contain"/>@endif
                    <h3 class="mt-4 text-lg font-bold">{{ $t }}</h3>
                    <p class="mt-2 text-[0.9rem] leading-relaxed text-white/85">{{ $s }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- 7. TOP ALL-INCLUSIVE TOURS --}}
<section class="bg-[#f3faff] py-16 lg:py-24" aria-labelledby="top-title">
    <div class="container-x">
        <div class="mx-auto max-w-3xl text-center">
            <h2 id="top-title" class="gst-h2">Top All-Inclusive Tours You’ll Love</h2>
            <p class="mt-5 text-[0.95rem] leading-relaxed text-ink-soft">Our tours cover everything—accommodation, meals, transfers, and activities. These traveler favorites offer comfort, convenience, and unforgettable adventures.</p>
        </div>
        @foreach($groups as [$slug, $title, $sub, $bgRef, $slugs])
            @php $list = collect($slugs)->map(fn ($s) => $bySlug[$s] ?? null)->filter(); $bg = $img($bgRef); @endphp
            @continue($list->isEmpty())
            <div class="mt-14">
                <div class="relative isolate overflow-hidden px-6 py-8 text-white sm:px-10">
                    @if($bg)<x-picture :path="$bg->path" alt="" sizes="100vw" class="absolute inset-0 -z-20 h-full w-full object-cover"/>@endif
                    <span class="absolute inset-0 -z-10 bg-brand-navy/70" aria-hidden="true"></span>
                    <h3 class="text-2xl font-bold sm:text-3xl">{{ $title }}</h3><p class="mt-1 font-semibold">{{ $sub }}</p>
                </div>
                <div data-carousel="all" class="mt-6 flex snap-x snap-mandatory gap-3 overflow-x-auto pb-4 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                    @foreach($list as $p)
                        <x-gst-package-card :package="$p" class="w-[85%] shrink-0 snap-start sm:w-[calc(50%-0.4rem)] lg:w-[calc(33.333%-0.5rem)]"/>
                    @endforeach
                </div>
                <p class="mt-4 text-center"><a href="{{ route('tours.show', $slug) }}" class="btn-box ghost">View all {{ $title }}</a></p>
            </div>
        @endforeach
    </div>
</section>

{{-- 8. EMBARK ON YOUR NEXT ADVENTURE --}}
@include('partials.nz.embark')

{{-- 9. TESTIMONIALS --}}
@include('partials.nz.reviews')

{{-- 10. GALLERY --}}
<section class="bg-[#f3faff] py-16 lg:py-24" aria-labelledby="gallery-title">
    <div class="container-x text-center">
        <h2 id="gallery-title" class="gst-h2">Gallery</h2>
        <p class="mx-auto mt-4 max-w-2xl text-[0.95rem] text-ink-soft">Step into the beauty of New Zealand through our gallery. Each photo tells a story of breathtaking landscapes, vibrant culture, and unforgettable adventures</p>
    </div>
    @include('partials.gst.marquee', ['items' => collect($gallery)->map(fn ($g) => [$img('2025/09/'.$g[0])?->path, $g[1]])->all()])
</section>

{{-- 11. STRESS-FREE PAYMENTS, 12. PARTNERS + NEWSLETTER, 13. ARTICLES --}}
@include('partials.nz.payments')
@include('partials.sections.partners')
@include('partials.nz.newsletter')
@include('partials.nz.articles')
@endsection
