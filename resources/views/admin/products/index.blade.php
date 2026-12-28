<x-admin-layout title="Products">
    <x-admin.filters placeholder="Search name or SKU" :statuses="['draft' => 'Draft', 'published' => 'Published', 'archived' => 'Archived']" :create="route('admin.products.create')" create-label="Add product">
        <div><label for="filter-category" class="sr-only">Category</label><select id="filter-category" name="category" class="!w-auto"><option value="">All categories</option>@foreach ($categories as $id => $name)<option value="{{ $id }}" @selected((int) request('category') === $id)>{{ $name }}</option>@endforeach</select></div>
    </x-admin.filters>
    <x-admin.table :headers="['Product', 'Category', 'Price', 'Stock', 'Status', 'Actions']" :rows="$products" empty="No products found">
        @foreach ($products as $product)
            <tr class="hover:bg-slate-50">
                <td class="table-td"><div class="flex items-center gap-3"><img src="{{ $product->imageUrl() }}" alt="" width="40" height="40" loading="lazy" class="h-10 w-10 rounded-lg object-cover"><div class="w-56"><a href="{{ route('admin.products.show', $product) }}" class="block truncate font-semibold hover:text-brand-700">{{ $product->name }}</a><span class="text-xs text-slate-500">{{ $product->sku }}</span></div></div></td>
                <td class="table-td">{{ $product->category?->name }}</td>
                <td class="table-td">{{ money($product->base_price) }}</td>
                <td class="table-td"><span @class(['font-semibold text-rose-700' => $product->isLowStock()])>{{ $product->stock_quantity }}</span></td>
                <td class="table-td"><x-status-badge :status="$product->status" /> @if (! $product->is_active && $product->status !== 'archived')<x-status-badge status="inactive" label="Hidden" />@endif</td>
                <x-admin.actions :name="$product->name" :edit="route('admin.products.edit', $product)" :delete="$product->status === 'archived' ? null : route('admin.products.destroy', $product)" delete-label="Archive" />
            </tr>
        @endforeach
    </x-admin.table>
</x-admin-layout>
