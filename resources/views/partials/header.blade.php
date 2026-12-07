@php
    // Header copied from gonewzealandtours.com (2026-11-30): transparent top bar (email, phone, "Get $1,000 off", Start Your Adventure)
    // + logo and menu (Home, Self Drive, Chauffeur Driven, Coach Tours, About) with pale-blue mega menus of photo cards.
    $m = fn (string $ref) => \App\Models\Media::bySource($ref)?->path;
    // Menu copied from gonewzealandtours.com (2026-12-07): Home, three tour-type mega menus (a featured card + the "exclusive tours" link list),
    // FAQS, About Us (four photo cards) and Contact Us. Package slugs are the ones the live menu lists.
    $menus = [
        'self' => ['Self Drive', route('tours.show', 'self-drive'), [
            ['Discover More of New Zealand', route('tours.show', 'self-drive'), 'src:2025/10/self-drive-menu.png', 'Experience New Zealand’s stunning landscapes and culture with expertly crafted guided and self-drive tours.'],
        ]],
        'chauffeur' => ['Chauffeur Driven', route('tours.show', 'chauffeur-driven'), [
            ['Private Chauffeur Tours', route('tours.show', 'chauffeur-driven'), 'src:2025/12/home-chauffuer-image-travel.webp', 'Relax and explore New Zealand effortlessly with professional drivers, tailored itineraries, and premium comfort.'],
        ]],
        'coach' => ['Coach Tours', route('tours.show', 'coach-tours'), [
            ['Coach Tours', route('tours.show', 'coach-tours'), 'src:2025/10/North-Island-Tours.webp', 'Discover New Zealand’s highlights on premium coach tours designed for comfort, connection, and effortless travel across iconic destinations.'],
        ]],
    ];
    $boxes = [
        'self' => ['Discover even more of New Zealand on our Exclusive Tours!', route('tours.show', 'self-drive'), [
            'southern-splendor-5-day-south-island-highlights-self-drive' => 'Southern Splendor: 5 Day South Island Highlights Self Drive',
            'southern-alps-signature-journey' => 'Southern Alps Signature Journey',
            'south-island-signature-circuit' => 'South Island Signature Circuit',
            'pure-south-island-discovery' => 'Pure South Island Discovery',
            'majestic-south-10-day-highlights-of-the-south-island-self-drive' => 'Majestic South: 10 Day Highlights of the South Island Self Drive',
            '12-day-north-south-island-highlights' => '12-Day North & South Island Highlights',
            'the-northbound-journey' => 'The Northbound Journey',
        ]],
        'chauffeur' => ['Discover even more of New Zealand on our Exclusive Tours!', route('tours.show', 'chauffeur-driven'), [
            'northern-horizons-chauffeur-escape' => 'Northern Horizons Chauffeur Escape',
            'coast-to-glaciers-9-day-private-chauffeur-journey' => 'Coast to Glaciers: 9-Day Private Chauffeur Journey',
            'north-island-chauffeur-explorer' => 'North Island Chauffeur Explorer',
            '7-day-north-island-classic-chauffeur-experience' => '7 Day North Island Classic Chauffeur Experience',
            'aotearoa-elegance-8-day-chauffeur-escape' => 'Aotearoa Elegance: 8-Day Chauffeur Escape',
            'south-island-wonders-trail-12-day-chauffeured-escape' => 'South Island Wonders Trail: 12 Day Chauffeured Escape',
            'southern-lakes-glacier-coast-10-day-private-chauffeur-journey' => 'Southern Lakes & Glacier Coast: 10-Day Private Chauffeur Journey',
            '14-day-northbound-chauffeur-discovery' => '14 Day Northbound Chauffeur Discovery',
        ]],
        'coach' => ['Discover even more of New Zealand on our Exclusive Tours!', route('tours.show', 'coach-tours'), [
            '14-day-new-zealand-scenic-explorer' => '14 Day New Zealand Scenic Explorer',
            '9-day-north-island-discovery-tour' => '9 Day North Island Discovery Tour',
            '10-day-south-island-scenic-discovery' => '10 Day South Island Scenic Discovery',
            '11-day-south-island-christmas-journey' => '11 Day South Island Christmas Journey',
            '14-day-south-island-in-depth' => '14 Day South Island In Depth',
            '16-day-new-zealand-highlights-journey' => '16 Day New Zealand Highlights Journey',
            '17-day-new-zealand-festive-journey' => '17 Day New Zealand Festive Journey',
            '19-day-new-zealand-by-rail-cruise-coach' => '19 Day New Zealand by Rail, Cruise & Coach',
        ]],
    ];
    $about = ['About Us', route('about'), [
        ['Why Us', url('/why-us'), 'src:2025/09/987716c7710bb01ee32003f4188690ae924ee897.jpg', 'Choosing the right travel company makes all the difference between an ordinary trip and a lifetime experience.'],
        ['Meet Our Team', route('team'), 'src:2025/10/GNZT-TEAM.png', 'Behind every unforgettable journey is a passionate team. Get to know the travel experts who turn your trip into a once-in-a-lifetime experience.'],
        ['Testimonials', route('testimonials'), 'src:2025/10/Emma.webp', 'Hear from travelers whose ordinary trips became extraordinary experiences — all thanks to choosing the right travel company.'],
        ['Blogs', route('blog.index'), 'src:2025/09/e1668b11428b37a11d19114841a8d433dc0bc0cc.jpg', 'From insider tips to inspiring stories, our blog is your gateway to unforgettable travel. Discover how the right planning makes all the difference.'],
    ]];
    $menus['about'] = $about;
    $logo = \App\Models\Media::forPath($site['logo'] ?? null);
    // Phones/tablets: the header is always dark (see-through over a dark hero, navy after scrolling or on light pages), so the white logo
    // (Saltire shield kept, wordmark white). An uploaded logo (Site settings) is shown as uploaded.
    $logoSrc = $logo ? $logo->url(min(480, max($logo->widths))) : asset('images/site/logo.webp').'?v='.@filemtime(public_path('images/site/logo.webp'));
    $logoDesktop = $logo ? null : asset('images/site/logo.webp').'?v='.@filemtime(public_path('images/site/logo.webp')); // desktop keeps the original colours
    $solid = \Illuminate\Support\Facades\View::hasSection('solid_header');
    $email = $site['email'] ?? '';
    $phone = $site['phone'] ?? '';
    $phoneDisplay = $site['phone_display'] ?: $phone;
@endphp
<header class="{{ $solid ? 'sticky' : 'fixed inset-x-0' }} top-0 z-40 transition-colors duration-300"
        x-data="{ mobile: false, menu: null, scrolled: {{ $solid ? 'true' : 'false' }},
                  hover(name) { if (window.matchMedia('(hover: hover)').matches) this.menu = name } }"
        @keydown.escape="mobile = false; menu = null" @click.outside="menu = null"
        @if(! $solid) x-init="scrolled = window.scrollY > 24" @scroll.window.passive="scrolled = window.scrollY > 24" @endif
        :class="scrolled || mobile ? 'bg-brand-navy-dark/95 backdrop-blur shadow-lg' : 'bg-transparent'">
    {{-- Logo + menu --}}
    <div class="container-x flex items-center justify-between gap-4 text-white transition-[padding] duration-300" :class="scrolled || mobile ? 'py-2.5' : 'py-4'">
        <a href="{{ route('home') }}" class="shrink-0" aria-label="{{ $site['brand_name'] }}">
            <picture>@if($logoDesktop)<source media="(min-width: 1024px)" srcset="{{ $logoDesktop }}">@endif<img src="{{ $logoSrc }}" alt="{{ $site['brand_name'] }}" width="260" height="68" class="h-11 w-auto lg:h-12"></picture>
        </a>

        <nav class="hidden lg:flex items-center gap-1 whitespace-nowrap uppercase text-[0.9rem] xl:text-[1.02rem]" aria-label="Main">
            <a href="{{ route('home') }}" class="px-2 py-2 hover:text-brand-gold xl:px-4" @if(request()->routeIs('home')) aria-current="page" @endif>Home</a>
            @foreach($menus as $key => [$label, $href, $cards])
                @if($key === 'about')<a href="{{ route('faqs') }}" class="px-2 py-2 hover:text-brand-gold xl:px-4" @if(request()->routeIs('faqs')) aria-current="page" @endif>FAQS</a>@endif
                <div @mouseenter="hover('{{ $key }}')" @mouseleave="menu === '{{ $key }}' && (menu = null)">
                    <span class="inline-flex items-center" :class="menu === '{{ $key }}' && 'text-brand-gold'">
                        <a href="{{ $href }}" class="py-2 pl-2 pr-1 hover:text-brand-gold xl:pl-4">{{ $label }}</a>
                        <button type="button" class="py-2 pr-2 xl:pr-4" :aria-expanded="menu === '{{ $key }}'" aria-controls="mega-{{ $key }}" aria-label="Show the {{ $label }} menu"
                                @click="menu = menu === '{{ $key }}' ? null : '{{ $key }}'">
                            <span class="inline-flex transition" :class="menu === '{{ $key }}' && 'rotate-180'"><x-icon name="chevron-down" class="size-4"/></span>
                        </button>
                    </span>
                    <div id="mega-{{ $key }}" x-show="menu === '{{ $key }}'" x-cloak x-transition.opacity.duration.200ms
                         class="absolute inset-x-0 top-full whitespace-normal before:absolute before:inset-x-0 before:-top-4 before:h-4">
                        <div class="container-x">
                            <div class="grid gap-6 bg-[#d3e6f4] p-6 text-brand-navy shadow-2xl" style="grid-template-columns: repeat({{ count($cards) + (isset($boxes[$key]) ? 1 : 0) }}, minmax(0, 1fr))">
                                @foreach($cards as [$title, $url, $stem, $text])
                                    <a href="{{ $url }}" class="group block min-w-0" @click="menu = null">
                                        <span class="block aspect-[16/9] overflow-hidden bg-brand-sky">
                                            @if($p = $m($stem))<x-picture :path="$p" sizes="24rem" class="h-full w-full object-cover transition duration-700 group-hover:scale-105"/>@endif
                                        </span>
                                        <span class="mt-3 block text-lg font-semibold text-brand-blue group-hover:text-brand-red">{{ $title }}</span>
                                        <span class="mt-1 block text-[0.8rem] leading-snug text-ink-soft">{{ $text }}</span>
                                    </a>
                                @endforeach
                                @if(isset($boxes[$key]))
                                    <div class="-my-6 -mr-6 min-w-0 bg-brand-sky p-6">
                                        <p class="text-2xl font-bold leading-tight text-brand-blue">{{ $boxes[$key][0] }}</p>
                                        <ul class="mt-4 space-y-3 text-[0.95rem]">
                                            @foreach($boxes[$key][2] as $slug => $t)
                                                <li><a href="{{ route('packages.show', $slug) }}" class="flex items-start gap-2.5 text-ink hover:text-brand-red" @click="menu = null"><x-icon name="arrow-right" class="mt-0.5 size-4 shrink-0 text-brand-red"/>{{ $t }}</a></li>
                                            @endforeach
                                        </ul>
<a href="{{ $boxes[$key][1] }}" class="mt-4 inline-flex items-center gap-1.5 text-[0.85rem] font-bold uppercase tracking-wider text-brand-blue hover:text-brand-red" @click="menu = null; mobile = false">View More Packages <x-icon name="arrow-right" class="size-3.5"/></a>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
            <a href="{{ route('contact') }}" class="px-2 py-2 hover:text-brand-gold xl:px-4" @if(request()->routeIs('contact')) aria-current="page" @endif>Contact Us</a>
        </nav>

        <button type="button" class="lg:hidden flex shrink-0 items-center gap-2 rounded-full border-2 border-white py-1.5 pl-4 pr-3 text-xs font-extrabold uppercase tracking-[0.14em]" :aria-expanded="mobile" aria-controls="mobile-menu" @click="mobile = !mobile">
            <span x-text="mobile ? 'Close' : 'Menu'">Menu</span>
            <x-icon name="menu" class="size-6" x-show="!mobile"/>
            <x-icon name="x" class="size-6" x-show="mobile" x-cloak/>
        </button>
    </div>

    {{-- Mobile mega menu (below lg): fills the screen under the bar and locks the page scroll. Quick actions on top,
         then one accordion per menu with "View all" + a grid of photo tiles (the same $menus cards as desktop),
         simple links, and contact details at the bottom. --}}
    <nav id="mobile-menu" class="lg:hidden bg-white text-brand-navy" x-show="mobile" x-cloak aria-label="Mobile"
         x-data="{ sec: 'self' }" x-effect="document.documentElement.classList.toggle('overflow-hidden', mobile)"
         x-transition:enter="transition duration-200 ease-out" x-transition:enter-start="opacity-0 -translate-y-2" x-transition:enter-end="opacity-100 translate-y-0">
        <div class="flex h-[calc(100svh-4rem)] flex-col overflow-y-auto overscroll-contain">
            <div class="container-x grid grid-cols-2 gap-2 border-b border-brand-sky py-3">
                <button type="button" class="btn btn-primary btn-sm" @click="mobile = false; $store.modal.show()">Free Quote</button>
                @if($phone)
                    <a class="btn btn-outline-blue btn-sm" href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}"><x-icon name="phone" class="size-3.5"/> Call Us</a>
                @else
                    <a class="btn btn-outline-blue btn-sm" href="{{ route('contact') }}">Contact Us</a>
                @endif
            </div>

            <div class="container-x py-1">
                <a class="flex items-center justify-between border-b border-brand-sky py-3.5 text-[0.95rem] font-bold" href="{{ route('home') }}">Home</a>
                @foreach($menus as $key => [$label, $href, $cards])
                    <div class="border-b border-brand-sky">
                        <button type="button" class="flex w-full items-center justify-between py-3.5 text-[0.95rem] font-bold" :class="sec === '{{ $key }}' && 'text-brand-blue'"
                                :aria-expanded="sec === '{{ $key }}'" aria-controls="m-{{ $key }}" @click="sec = sec === '{{ $key }}' ? null : '{{ $key }}'">
                            {{ $label }}
                            <span class="grid size-7 place-items-center rounded-full bg-brand-sky-light transition" :class="sec === '{{ $key }}' && 'rotate-180 bg-brand-sky'"><x-icon name="chevron-down" class="size-4"/></span>
                        </button>
                        <div id="m-{{ $key }}" x-show="sec === '{{ $key }}'" x-cloak class="pb-4">
                            <div class="grid grid-cols-2 gap-2">
                                @foreach($cards as [$title, $url, $stem, $text])
                                    <a href="{{ $url }}" class="group relative block h-28 overflow-hidden rounded-lg bg-brand-sky {{ $loop->last && $loop->count % 2 ? 'col-span-2' : '' }}" @click="mobile = false">
                                        @if($p = $m($stem))<x-picture :path="$p" alt="" sizes="(min-width: 640px) 50vw, 100vw" class="absolute inset-0 h-full w-full object-cover transition duration-500 group-hover:scale-105"/>@endif
                                        <span class="absolute inset-0 bg-gradient-to-t from-[#021a29]/85 via-[#021a29]/25 to-transparent"></span>
                                        <span class="absolute inset-x-3 bottom-2.5 text-[0.85rem] font-bold leading-tight text-white">{{ $title }}</span>
                                    </a>
                                @endforeach
                            </div>
                            @if(isset($boxes[$key]))
                                <div class="mt-3 rounded-lg bg-brand-sky-light p-4">
                                    <p class="text-[0.95rem] font-bold leading-snug text-brand-blue">{{ $boxes[$key][0] }}</p>
                                    <ul class="mt-2 text-[0.9rem]">
                                        @foreach($boxes[$key][2] as $slug => $t)
                                            <li><a href="{{ route('packages.show', $slug) }}" class="flex items-start gap-2.5 py-1.5" @click="mobile = false"><x-icon name="arrow-right" class="mt-0.5 size-4 shrink-0 text-brand-red"/>{{ $t }}</a></li>
                                        @endforeach
                                    </ul>
<a href="{{ $boxes[$key][1] }}" class="mt-4 inline-flex items-center gap-1.5 text-[0.85rem] font-bold uppercase tracking-wider text-brand-blue hover:text-brand-red" @click="menu = null; mobile = false">View More Packages <x-icon name="arrow-right" class="size-3.5"/></a>
                                </div>
                            @endif
                            <a href="{{ $href }}" class="mt-3 inline-flex items-center gap-1.5 text-[0.8rem] font-bold uppercase tracking-wider text-brand-blue" @click="mobile = false">View all {{ $label }} <x-icon name="arrow-right" class="size-3.5"/></a>
                        </div>
                    </div>
                @endforeach
                <a class="flex items-center justify-between border-b border-brand-sky py-3.5 text-[0.95rem] font-bold" href="{{ route('contact') }}" @click="mobile = false">Contact Us</a>
                <div class="grid grid-cols-2 gap-x-4 py-2 text-[0.9rem] font-semibold">
                    @foreach([['Destinations', route('destinations.index')], ['All Packages', route('packages.index')], ['Travel Blog', route('blog.index')], ['FAQs', route('faqs')], ['Testimonials', route('testimonials')]] as [$t, $u])
                        <a class="flex items-center justify-between border-b border-brand-sky py-3" href="{{ $u }}" @click="mobile = false">{{ $t }} <x-icon name="arrow-right" class="size-3.5 text-brand-blue"/></a>
                    @endforeach
                </div>
            </div>

            <div class="mt-auto bg-brand-sky-light">
                <div class="container-x space-y-2 py-4 text-sm">
                    <button type="button" class="flex w-full items-center gap-3 rounded-lg bg-brand-navy px-4 py-3 text-left text-white"
                            data-title="Get $1,000 off your Scotland trip" @click="mobile = false; $store.modal.show({form:'header_modal', ...$el.dataset})">
                        <x-icon name="sparkle" class="size-5 shrink-0 text-brand-gold"/>
                        <span><span class="block font-bold">Get $1,000 Off</span><span class="block text-[0.75rem] text-white/75">Ask us how to save on your Scotland trip</span></span>
                    </button>
                    @if($phone)<a class="flex items-center gap-3 py-1 font-semibold" href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}"><x-icon name="phone" class="size-4 text-brand-blue"/>{{ $phoneDisplay }} <span class="text-ink-soft font-normal">USA/Canada</span></a>@endif
                    @if($email)<a class="flex items-center gap-3 py-1 font-semibold" href="mailto:{{ $email }}"><x-icon name="mail" class="size-4 text-brand-blue"/>{{ $email }}</a>@endif
                </div>
            </div>
        </div>
    </nav>
</header>
