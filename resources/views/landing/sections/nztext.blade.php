{{-- A heading with paragraphs, bullets, optional photo and button, as written on gonewzealandtours.com. --}}
@php $img = ! empty($s['image']) ? \App\Models\Media::forPath($s['image']) : null; @endphp
<section class="{{ $n % 2 ? 'bg-white' : 'bg-[#f3faff]' }} py-14 lg:py-20" @if(! empty($s['title'])) aria-labelledby="t-{{ $n }}" @endif>
    <div class="container-x {{ $img ? 'grid items-center gap-10 lg:grid-cols-2' : 'max-w-4xl' }}">
        @if($img)<div class="aspect-[4/3] overflow-hidden"><x-picture :path="$img->path" sizes="(min-width: 1024px) 40rem, 100vw" class="h-full w-full object-cover"/></div>@endif
        <div class="{{ $img ? '' : 'text-center' }}">
            @if(! empty($s['title']))<h2 id="t-{{ $n }}" class="gst-h2">{{ $s['title'] }}</h2>@endif
            @foreach($s['paras'] ?? [] as $p)<p class="mt-5 text-[0.95rem] leading-relaxed text-ink-soft">{{ $p }}</p>@endforeach
            @if(! empty($s['bullets']))
                <ul class="mt-6 grid gap-2 text-[0.95rem] {{ $img ? '' : 'mx-auto max-w-xl text-left' }}">
                    @foreach($s['bullets'] as $b)<li class="flex items-start gap-2"><x-icon name="check" class="mt-1 size-4 shrink-0 text-brand-blue"/>{{ $b }}</li>@endforeach
                </ul>
            @endif
            @if(! empty($s['button']))<button type="button" class="btn-pill mt-8" @click="$store.modal.show()">{{ $s['button'] }}</button>@endif
        </div>
    </div>
</section>
