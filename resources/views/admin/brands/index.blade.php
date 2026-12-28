<x-admin-layout title="Brands">
    <x-admin.filters placeholder="Search brands" :statuses="['active' => 'Active', 'inactive' => 'Inactive']" :create="route('admin.brands.create')" create-label="Add brand" />
    <x-admin.table :headers="['Brand', 'Products', 'Featured', 'Status', 'Actions']" :rows="$brands" empty="No brands found">
        @foreach ($brands as $brand)<tr class="hover:bg-slate-50"><td class="table-td"><div class="flex items-center gap-3"><img src="{{ $brand->logoUrl() }}" alt="" width="40" height="40" loading="lazy" class="h-10 w-10 rounded-lg object-cover"><span class="font-semibold">{{ $brand->name }}</span></div></td><td class="table-td">{{ $brand->products_count }}</td><td class="table-td">{{ $brand->is_featured ? 'Yes' : 'No' }}</td><td class="table-td"><x-status-badge :status="$brand->is_active ? 'active' : 'inactive'" /></td><x-admin.actions :name="$brand->name" :edit="route('admin.brands.edit', $brand)" :delete="route('admin.brands.destroy', $brand)" /></tr>@endforeach
    </x-admin.table>
</x-admin-layout>
