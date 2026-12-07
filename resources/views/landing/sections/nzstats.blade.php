{{-- Number row (e.g. 15000+ Satisfied Travelers, 4.9/5.0 Average Rating). --}}
<section class="bg-brand-navy py-10 text-white">
    <dl class="container-x grid grid-cols-2 gap-6 text-center lg:grid-cols-{{ min(4, max(2, count($s['items']))) }}">
        @foreach($s['items'] as [$v, $l])
            <div class="flex flex-col-reverse items-center"><dt class="mt-1 text-[0.75rem] font-medium uppercase tracking-wide text-white/85">{{ $l }}</dt><dd class="text-3xl font-extrabold sm:text-4xl">{{ $v }}</dd></div>
        @endforeach
    </dl>
</section>
