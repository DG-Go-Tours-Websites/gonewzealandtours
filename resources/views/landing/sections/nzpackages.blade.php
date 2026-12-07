{{-- Package cards in the order the source page lists them. --}}
@php $list = collect($s['packages'])->map(fn ($slug) => $packagesBySlug[$slug] ?? null)->filter()->values(); @endphp
@if($list->isNotEmpty())
<section class="bg-[#f3faff] py-14 lg:py-20" aria-label="Packages">
    <div class="container-x">
        <div class="mx-auto grid max-w-6xl gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($list as $p)<x-gst-package-card :package="$p"/>@endforeach
        </div>
    </div>
</section>
@endif
