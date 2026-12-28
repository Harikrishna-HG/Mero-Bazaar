@props(['post'])

<article class="card group relative flex flex-col overflow-hidden hover:shadow-md">
    <img src="{{ $post->imageUrl() }}" alt="" loading="lazy" width="600" height="360" class="aspect-[5/3] w-full object-cover">
    <div class="flex flex-1 flex-col p-5"><p class="text-xs text-slate-500">{{ $post->category?->name }} · {{ $post->published_at->format('d M Y') }}</p><h2 class="mt-1.5 font-bold leading-snug text-slate-900 group-hover:text-brand-700"><a href="{{ $post->url() }}" class="after:absolute after:inset-0">{{ $post->title }}</a></h2><p class="mt-2 line-clamp-3 text-sm text-slate-600">{{ $post->excerpt }}</p></div>
</article>
