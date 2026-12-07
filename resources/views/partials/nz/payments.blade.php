{{-- "Stress-Free Payments" four points, copied from gonewzealandtours.com. --}}
@php
    $pay = [['Group-130.png', 'No More Payment Hassles', 'Each traveler pays individually online, so managing payments is easy and hassle-free.'],
            ['Group-133.png', 'Fast & Secure Payments', 'Enjoy fast, safe, and secure transactions from anywhere with ease and confidence.'],
            ['Group-134.png', 'Instant Booking Confirmation', 'Once your group is ready, booking confirmations are sent instantly for your convenience.'],
            ['Group-135.png', 'Flexible Payment Options', 'Choose the best payment option for everyone, ensuring a smooth, flexible process.']];
@endphp
<section class="bg-white py-16 lg:py-24" aria-labelledby="pay-title">
    <div class="container-x">
        <div class="mx-auto max-w-3xl text-center">
            <h2 id="pay-title" class="gst-h2">Stress-Free Payments with Our Simple Online Booking System</h2>
            <p class="mt-5 text-[0.95rem] leading-relaxed text-ink-soft">Planning a group trip should be fun, not stressful. Our easy-to-use payment system eliminates the hassle of chasing down payments from your group, making booking smooth and simple.</p>
        </div>
        <div class="mt-12 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
            @foreach($pay as [$icon, $t, $s])
                <div class="text-center">
                    @if($m = \App\Models\Media::bySource('src:2025/09/'.$icon))<x-picture :path="$m->path" alt="" sizes="5rem" class="mx-auto size-16 object-contain"/>@endif
                    <h3 class="mt-4 text-lg font-bold">{{ $t }}</h3>
                    <p class="mt-2 text-[0.9rem] leading-relaxed text-ink-soft">{{ $s }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>
