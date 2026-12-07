{{-- "Stay Connected on special offers / Subscribe to Our Newsletter Today!" band, copied from gonewzealandtours.com. --}}
@php $news = \App\Models\Media::bySource('src:2025/09/Special-offers-section-image-6.webp'); @endphp
<section class="relative isolate overflow-hidden py-20 text-center text-white" aria-labelledby="news-title">
    @if($news)<x-picture :path="$news->path" alt="" sizes="100vw" class="absolute inset-0 -z-20 h-full w-full object-cover"/>@endif
    <div class="absolute inset-0 -z-10 bg-brand-navy-dark/70" aria-hidden="true"></div>
    <div class="container-x max-w-3xl">
        <p class="text-sm font-bold uppercase tracking-wide">Stay Connected on special offers</p>
        <h2 id="news-title" class="mt-3 text-3xl font-bold sm:text-4xl">Subscribe to Our Newsletter Today!</h2>
        <button type="button" class="btn-pill mt-8" data-title="Newsletter" data-prefill="Please add me to your special offers newsletter." @click="$store.modal.show({form:'package_question', ...$el.dataset})">Subscribe</button>
    </div>
</section>
