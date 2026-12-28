<x-store-layout :title="$page->metaTitle()" :meta-description="$page->meta_description ?: $page->excerpt">
    <article class="container-page max-w-3xl pt-6"><x-breadcrumbs :items="[$page->title => null]" /><h1 class="mt-4 text-3xl font-extrabold tracking-tight">{{ $page->title }}</h1><div class="rich-text mt-6">{!! $page->cleanContent() !!}</div><p class="mt-8 text-xs text-slate-500">Last updated {{ $page->updated_at->format('d M Y') }}</p></article>
</x-store-layout>
