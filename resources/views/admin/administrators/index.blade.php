<x-admin-layout title="Administrators">
    <x-admin.filters placeholder="Name or e-mail" :statuses="['active' => 'Active', 'inactive' => 'Inactive']" :create="route('admin.administrators.create')" create-label="Add administrator" />
    <x-admin.table :headers="['Name', 'Role', 'Last login', 'Status', 'Actions']" :rows="$administrators" empty="No administrators found">
        @foreach ($administrators as $administrator)<tr class="hover:bg-slate-50"><td class="table-td"><span class="font-semibold">{{ $administrator->name }}</span><span class="block text-xs text-slate-500">{{ $administrator->email }}</span></td><td class="table-td">{{ $administrator->roleLabel() }}</td><td class="table-td">{{ $administrator->last_login_at?->diffForHumans() ?? 'Never' }}</td><td class="table-td"><x-status-badge :status="$administrator->is_active ? 'active' : 'inactive'" /></td><x-admin.actions :name="$administrator->name" :edit="route('admin.administrators.edit', $administrator)" :delete="$administrator->is_active && ! $administrator->is(auth()->user()) ? route('admin.administrators.destroy', $administrator) : null" delete-label="Deactivate" /></tr>@endforeach
    </x-admin.table>
</x-admin-layout>
