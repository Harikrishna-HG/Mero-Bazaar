<x-admin-layout title="Variants">
    <x-admin.filters placeholder="Search variant, SKU or product" :statuses="['active' => 'Active', 'inactive' => 'Inactive']" />
    <p class="-mt-2 mb-4 text-sm text-slate-600">To add a variant, open the product it belongs to.</p>
    <x-admin.table :headers="['Product', 'Variant', 'SKU', 'Price', 'Stock', 'Status', 'Actions']" :rows="$variants" empty="No variants found">
        @foreach ($variants as $variant)<tr class="hover:bg-slate-50"><td class="table-td"><a href="{{ route('admin.products.show', $variant->product) }}" class="font-medium hover:text-brand-700">{{ $variant->product->name }}</a></td><td class="table-td">{{ $variant->name }}</td><td class="table-td">{{ $variant->sku }}</td><td class="table-td">{{ money($variant->price) }}</td><td class="table-td">{{ $variant->stock_quantity }}</td><td class="table-td"><x-status-badge :status="$variant->is_active ? 'active' : 'inactive'" /></td><x-admin.actions :name="$variant->name" :edit="route('admin.variants.edit', $variant)" :delete="route('admin.variants.destroy', $variant)" delete-label="Remove" /></tr>@endforeach
    </x-admin.table>
</x-admin-layout>
