{{-- "Embark on Your Next Adventure" counters band, copied from gonewzealandtours.com. --}}
@php $adv = \App\Models\Media::bySource('src:2025/10/Get-Free-Quote-section-image-1.webp'); @endphp
<section class="relative isolate overflow-hidden py-24 text-center text-white" aria-labelledby="adv-title">
    @if($adv)<x-picture :path="$adv->path" alt="" sizes="100vw" class="absolute inset-0 -z-20 h-full w-full object-cover"/>@endif
    <div class="absolute inset-0 -z-10 bg-brand-navy-dark/65" aria-hidden="true"></div>
    <div class="container-x max-w-5xl">
        <h2 id="adv-title" class="text-3xl font-extrabold sm:text-5xl">Embark on Your Next Adventure<span class="mt-1 block font-normal italic">Book Your Dream Tour Today!</span></h2>
        <dl class="mx-auto mt-12 grid max-w-5xl grid-cols-2 gap-4 lg:grid-cols-4 lg:gap-5">
            @foreach([[214, 'NZ Locations'], [149, 'Private Tours'], [12, 'Personal Advisors'], [7, 'Days Support']] as [$v, $l])
                <div class="flex flex-col-reverse items-center rounded-md border border-white/30 bg-white/[0.06] px-4 py-7 sm:py-8">
                    <dt class="mt-2 text-[0.7rem] font-medium uppercase sm:text-[0.8rem]">{{ $l }}</dt>
                    <dd class="text-5xl font-extrabold sm:text-6xl"><span data-count-to="{{ $v }}">{{ $v }}</span></dd>
                </div>
            @endforeach
        </dl>
        <button type="button" class="btn btn-primary btn-lg mt-14" @click="$store.modal.show()">Get Quote Now!</button>
    </div>
</section>
