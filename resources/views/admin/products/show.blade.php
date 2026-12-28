<x-admin-layout :title="$product->name">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div class="flex gap-2"><x-status-badge :status="$product->status" />@unless ($product->is_active)<x-status-badge status="inactive" label="Hidden" />@endunless</div>
        <div class="flex flex-wrap gap-2">
            @if ($product->status === 'published' && $product->is_active)<a href="{{ $product->url() }}" class="btn-outline btn-sm">View in store</a>@endif
            <a href="{{ route('admin.inventory.show', $product) }}" class="btn-outline btn-sm">Adjust stock</a>
            <a href="{{ route('admin.products.edit', $product) }}" class="btn-primary btn-sm">Edit</a>
        </div>
    </div>
    <div class="grid gap-6 xl:grid-cols-2">
        <x-admin.panel title="Details"><x-admin.details :items="['SKU' => $product->sku, 'Category' => $product->category?->name, 'Brand' => $product->brand?->name, 'Price' => money($product->base_price), 'Before discount' => $product->compare_price ? money($product->compare_price) : null, 'Stock' => (string) $product->stock_quantity, 'Low-stock alert at' => (string) $product->low_stock_threshold, 'Sold' => (string) $product->sold_count, 'Rating' => $product->rating_count ? $product->rating_avg.' ('.$product->rating_count.')' : null]" /></x-admin.panel>
        <x-admin.panel title="Images">
            <ul class="grid grid-cols-3 gap-3">
                @forelse ($product->images as $image)
                    <li class="text-center"><img src="{{ $image->url() }}" alt="{{ $image->alt_text }}" loading="lazy" class="aspect-square w-full rounded-lg border border-slate-200 object-cover">
                        <div class="mt-1 flex justify-center">
                            @if ($image->is_primary)<span class="px-2 py-1.5 text-xs font-semibold text-slate-600">Main</span>@else<form method="POST" action="{{ route('admin.products.images.primary', [$product, $image]) }}">@csrf @method('PATCH')<button class="btn-ghost btn-sm">Make main</button></form>@endif
                            <form method="POST" action="{{ route('admin.products.images.destroy', [$product, $image]) }}" x-data @submit="confirm('Remove this image?') || $event.preventDefault()">@csrf @method('DELETE')<button class="btn-ghost btn-sm text-rose-700">Remove</button></form>
                        </div></li>
                @empty<li class="col-span-3 text-sm text-slate-600">No images yet. Add some from the edit page.</li>@endforelse
            </ul>
        </x-admin.panel>
    </div>
    <section class="mt-6">
        <div class="mb-3 flex items-center justify-between"><h2 class="font-bold">Variants</h2><a href="{{ route('admin.variants.create', $product) }}" class="btn-outline btn-sm">Add variant</a></div>
        <x-admin.table :headers="['Variant', 'SKU', 'Price', 'Stock', 'Status', 'Actions']" :rows="$product->variants" empty="No variants">
            @foreach ($product->variants as $variant)<tr><td class="table-td font-medium">{{ $variant->name }}</td><td class="table-td">{{ $variant->sku }}</td><td class="table-td">{{ money($variant->price) }}</td><td class="table-td">{{ $variant->stock_quantity }}</td><td class="table-td"><x-status-badge :status="$variant->is_active ? 'active' : 'inactive'" /></td><x-admin.actions :name="$variant->name" :edit="route('admin.variants.edit', $variant)" :delete="route('admin.variants.destroy', $variant)" delete-label="Remove" /></tr>@endforeach
        </x-admin.table>
    </section>
    <section class="mt-6"><h2 class="mb-3 font-bold">Latest stock movements</h2><x-admin.movements :movements="$movements" /></section>
</x-admin-layout>
