{{-- "Our Articles": the latest blog posts, as on gonewzealandtours.com. --}}
@php $articles = \App\Models\Post::published()->take(6)->get(); @endphp
@if($articles->isNotEmpty())
<section class="bg-white py-16 lg:py-24" aria-labelledby="articles-title">
    <div class="container-x">
        <h2 id="articles-title" class="gst-h2 text-center">Our Articles</h2>
        <div data-carousel="md" class="-mx-4 mt-10 flex snap-x snap-mandatory gap-5 overflow-x-auto px-4 pb-4 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden md:mx-0 md:grid md:grid-cols-3 md:overflow-visible md:px-0">
            @foreach($articles as $post)
                <article class="w-[85%] shrink-0 snap-center md:w-auto">
                    <a href="{{ route('blog.show', $post) }}" class="block aspect-[16/10] overflow-hidden bg-brand-sky" tabindex="-1" aria-hidden="true">@if($post->image)<x-picture :path="$post->image" alt="" sizes="(min-width: 768px) 30rem, 85vw" class="h-full w-full object-cover"/>@endif</a>
                    <p class="mt-4 text-[0.75rem] font-bold uppercase tracking-wide text-brand-blue">{{ $post->category }} · {{ $post->published_at?->format('F j, Y') }}</p>
                    <h3 class="mt-2 text-lg font-bold leading-snug"><a href="{{ route('blog.show', $post) }}" class="hover:text-brand-red">{{ $post->title }}</a></h3>
                    <a href="{{ route('blog.show', $post) }}" class="mt-2 inline-block text-[0.85rem] font-bold text-brand-blue">Read More<span class="sr-only"> about {{ $post->title }}</span></a>
                </article>
            @endforeach
        </div>
    </div>
</section>
@endif
