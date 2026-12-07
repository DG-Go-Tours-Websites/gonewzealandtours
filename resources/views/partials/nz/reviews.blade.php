{{-- "What Travelers Are Saying About Our Tours": $items = [[name, when, text, photo ref|null], ...] (page-specific on the source), else the testimonials table. --}}
@php
    $cards = collect($items ?? [])->map(fn ($i) => ['name' => $i[0], 'when' => $i[1] ?? null, 'text' => $i[2], 'photo' => ! empty($i[3]) ? \App\Models\Media::bySource($i[3])?->path : null]);
    if ($cards->isEmpty()) {
        $cards = \App\Models\Testimonial::forPage()->take(3)->map(fn ($r) => ['name' => $r->name, 'when' => $r->source, 'text' => $r->quote, 'photo' => $r->photo]);
    }
@endphp
@if($cards->isNotEmpty())
<section class="bg-white py-16 lg:py-24" aria-labelledby="reviews-title">
    <div class="container-x">
        <h2 id="reviews-title" class="gst-h2 text-center">{{ $title ?? 'What Travelers Are Saying About Our Tours' }}</h2>
        <div data-carousel="md" class="-mx-4 mt-12 flex snap-x snap-mandatory gap-5 overflow-x-auto px-4 pb-4 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden md:mx-0 md:grid md:grid-cols-3 md:overflow-visible md:px-0">
            @foreach($cards->take(6) as $r)
                <figure class="w-[85%] shrink-0 snap-center rounded-lg border border-brand-sky bg-[#f3faff] p-6 md:w-auto">
                    <figcaption class="flex items-center gap-3">
                        @if($r['photo'])<x-picture :path="$r['photo']" alt="" sizes="3.5rem" class="size-14 rounded-full object-cover"/>@endif
                        <span><span class="block font-bold">{{ $r['name'] }}</span>@if($r['when'])<span class="block text-[0.75rem] text-ink-soft">{{ $r['when'] }}</span>@endif</span>
                        <span class="ml-auto text-brand-gold" aria-label="5 stars">★★★★★</span>
                    </figcaption>
                    <p class="mt-4 text-[0.9rem] leading-relaxed text-ink">{{ trim($r['text'], '“”" ') }}</p>
                    <p class="mt-3 text-[0.8rem] font-semibold text-brand-blue">See it on Google</p>
                </figure>
            @endforeach
        </div>
    </div>
</section>
@endif
