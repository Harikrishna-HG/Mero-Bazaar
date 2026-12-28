<x-admin-layout title="Blog categories">
    <x-admin.filters placeholder="Search categories" :statuses="['active' => 'Active', 'inactive' => 'Inactive']" :create="route('admin.blog-categories.create')" create-label="Add category" />
    <x-admin.table :headers="['Name', 'Posts', 'Status', 'Actions']" :rows="$categories" empty="No blog categories found">
        @foreach ($categories as $category)<tr class="hover:bg-slate-50"><td class="table-td font-semibold">{{ $category->name }}</td><td class="table-td">{{ $category->posts_count }}</td><td class="table-td"><x-status-badge :status="$category->is_active ? 'active' : 'inactive'" /></td><x-admin.actions :name="$category->name" :edit="route('admin.blog-categories.edit', $category)" :delete="route('admin.blog-categories.destroy', $category)" /></tr>@endforeach
    </x-admin.table>
</x-admin-layout>
