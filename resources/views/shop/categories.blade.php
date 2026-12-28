<x-store-layout title="All categories" meta-description="Browse every product category at Mero Bazaar.">
    <div class="container-page pt-6">
        <x-breadcrumbs :items="['Categories' => null]" />
        <h1 class="mt-4 text-2xl font-extrabold tracking-tight sm:text-3xl">All categories</h1>
        <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($categories as $category)
                <a href="{{ $category->url() }}" class="card group flex gap-4 p-4 transition hover:border-brand-300 hover:shadow-md">
                    <img src="{{ $category->imageUrl() }}" alt="" loading="lazy" width="96" height="96" class="h-24 w-24 shrink-0 rounded-lg object-cover">
                    <span class="min-w-0">
                        <span class="block font-bold text-slate-900 group-hover:text-brand-700">{{ $category->name }}</span>
                        <span class="mt-1 line-clamp-2 block text-sm text-slate-600">{{ $category->description }}</span>
                        <span class="mt-1 block text-xs text-slate-500">{{ $category->products_count }} {{ Str::plural('product', $category->products_count) }}</span>
                    </span>
                </a>
            @empty
                <x-empty-state title="No categories yet" class="sm:col-span-2 lg:col-span-3" />
            @endforelse
        </div>
    </div>
</x-store-layout>
