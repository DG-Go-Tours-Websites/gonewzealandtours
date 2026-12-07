{{-- "Special Offers for All Travelers" band, copied from gonewzealandtours.com. --}}
@php $badge = \App\Models\Media::bySource('src:2025/09/store-new-badges-svgrepo-com-1-1.png'); @endphp
<section class="bg-brand-navy py-14 text-center text-white" aria-labelledby="offer-title">
    <div class="container-x max-w-3xl">
        @if($badge)<x-picture :path="$badge->path" alt="" sizes="5rem" class="mx-auto size-16 object-contain"/>@endif
        <h2 id="offer-title" class="mt-4 text-3xl font-bold">Special Offers for All Travelers</h2>
        <p class="mt-4 text-lg">Save up to $1,000 on your 2026 summer tour! Reserve by October 20th and secure your dream vacation. It’s time to explore New Zealand!</p>
        <button type="button" class="btn-pill mt-8" data-title="Special offer" data-prefill="I'd like to claim the special offer (save up to $1,000)." @click="$store.modal.show({form:'package_quote', ...$el.dataset})">Get Offer Now!</button>
    </div>
</section>
