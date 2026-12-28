<x-admin-layout title="Inventory">
    <x-admin.filters placeholder="Search name or SKU" search-name="search" :statuses="['low' => 'Low stock', 'out' => 'Out of stock']" :create="route('admin.inventory.movements')" create-label="Movement history" />
    <x-admin.table :headers="['Product', 'SKU', 'Stock', 'Alert at', 'State', 'Actions']" :rows="$products" empty="No products found">
        @foreach ($products as $product)
            @php
                $isLow = $product->has_variants ? $product->variants->where('is_active', true)->contains(fn ($v) => $v->stock_quantity <= $v->low_stock_threshold) : $product->stock_quantity <= $product->low_stock_threshold;
            @endphp
            <tr class="hover:bg-slate-50"><td class="table-td"><span class="block max-w-xs truncate font-semibold">{{ $product->name }}</span>@if ($product->has_variants)<span class="text-xs text-slate-500">{{ $product->variants->count() }} variants</span>@endif</td><td class="table-td">{{ $product->sku }}</td><td class="table-td font-semibold tabular-nums">{{ $product->stock_quantity }}</td><td class="table-td tabular-nums">{{ $product->has_variants ? 'Per variant' : $product->low_stock_threshold }}</td><td class="table-td"><x-status-badge :status="$product->stock_quantity <= 0 ? 'failed' : ($isLow ? 'pending' : 'active')" :label="$product->stock_quantity <= 0 ? 'Out of stock' : ($isLow ? 'Low' : 'In stock')" /></td><x-admin.actions :name="$product->name"><a href="{{ route('admin.inventory.show', $product) }}" class="btn-outline btn-sm">Adjust</a></x-admin.actions></tr>
        @endforeach
    </x-admin.table>
</x-admin-layout>
