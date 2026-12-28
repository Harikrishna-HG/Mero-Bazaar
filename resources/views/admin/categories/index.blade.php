<x-admin-layout title="Categories">
    <x-admin.filters placeholder="Search categories" :statuses="['active' => 'Active', 'inactive' => 'Inactive']" :create="route('admin.categories.create')" create-label="Add category" />
    <x-admin.table :headers="['Category', 'Parent', 'Products', 'Order', 'Status', 'Actions']" :rows="$categories" empty="No categories found">
        @foreach ($categories as $category)<tr class="hover:bg-slate-50"><td class="table-td"><div class="flex items-center gap-3"><img src="{{ $category->imageUrl() }}" alt="" width="40" height="40" loading="lazy" class="h-10 w-10 rounded-lg object-cover"><span class="font-semibold">{{ $category->name }}</span></div></td><td class="table-td">{{ $category->parent?->name ?? '–' }}</td><td class="table-td">{{ $category->products_count }}</td><td class="table-td">{{ $category->sort_order }}</td><td class="table-td"><x-status-badge :status="$category->is_active ? 'active' : 'inactive'" /></td><x-admin.actions :name="$category->name" :edit="route('admin.categories.edit', $category)" :delete="route('admin.categories.destroy', $category)" /></tr>@endforeach
    </x-admin.table>
</x-admin-layout>
