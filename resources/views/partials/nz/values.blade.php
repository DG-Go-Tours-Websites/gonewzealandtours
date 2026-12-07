{{-- Four value points (Best Value, Trusted Expertise, Expert Local Guides, 24/7 Support), copied from gonewzealandtours.com. --}}
@php
    $img = fn (string $ref) => \App\Models\Media::bySource('src:'.$ref);
    $values = [['best-value-icon.png', 'Best Value', 'Enjoy more from every dollar spent with quality, comfort, and clear pricing across all New Zealand travel styles.'],
               ['Trusted-Expertise-icon.png', 'Trusted Expertise', 'Count on our experience and local networks to design trips that run smoothly from the moment your journey begins.'],
               ['Exclusive-Access-icon.png', 'Expert Local Guides', 'Access priority bookings, insider tips, and top New Zealand highlights with guides who know every destination well.'],
               ['24-7-support-icon.png', '24/7 Support', 'Our travel team is always available to answer questions and assist you before, during, and after your entire trip.']];
@endphp
<section class="bg-[#f3faff] py-12 lg:py-16" aria-label="Why book with us">
    <div class="container-x grid grid-cols-1 gap-8 sm:grid-cols-2 lg:grid-cols-4">
        @foreach($values as [$icon, $t, $s])
            <div class="text-center">
                @if($m = $img('2025/09/'.$icon))<x-picture :path="$m->path" alt="" sizes="4rem" class="mx-auto size-14 object-contain"/>@endif
                <h2 class="mt-4 text-lg font-bold">{{ $t }}</h2>
                <p class="mx-auto mt-2 max-w-[17rem] text-[0.9rem] leading-relaxed text-ink-soft">{{ $s }}</p>
            </div>
        @endforeach
    </div>
</section>
