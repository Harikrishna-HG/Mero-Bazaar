<x-store-layout title="Brands" meta-description="Shop genuine products by brand at Mero Bazaar.">
    <div class="container-page pt-6">
        <x-breadcrumbs :items="['Brands' => null]" />
        <h1 class="mt-4 text-2xl font-extrabold tracking-tight sm:text-3xl">Brands</h1>
        <div class="mt-6 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
            @forelse ($brands as $brand)
                <a href="{{ $brand->url() }}" class="card group p-4 text-center transition hover:border-brand-300 hover:shadow-md">
                    <img src="{{ $brand->logoUrl() }}" alt="" loading="lazy" width="96" height="96" class="mx-auto h-24 w-24 rounded-lg object-cover">
                    <span class="mt-3 block font-bold text-slate-900 group-hover:text-brand-700">{{ $brand->name }}</span>
                    <span class="text-xs text-slate-500">{{ $brand->products_count }} {{ Str::plural('product', $brand->products_count) }}</span>
                </a>
            @empty
                <x-empty-state title="No brands yet" class="col-span-full" />
            @endforelse
        </div>
    </div>
</x-store-layout>
