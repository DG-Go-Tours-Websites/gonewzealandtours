{{-- A row of short titled cards (benefits, steps, seasons ...). --}}
<section class="bg-white py-14 lg:py-20">
    <div class="container-x grid gap-6 sm:grid-cols-2 lg:grid-cols-{{ min(4, max(2, count($s['items']))) }}">
        @foreach($s['items'] as [$t, $text])
            <div class="rounded-lg border border-brand-sky bg-[#f3faff] p-6">
                <h3 class="text-lg font-bold">{{ $t }}</h3>
                <p class="mt-3 text-[0.9rem] leading-relaxed text-ink-soft">{{ $text }}</p>
            </div>
        @endforeach
    </div>
</section>
