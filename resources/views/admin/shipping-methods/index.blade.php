<x-admin-layout title="Shipping methods">
    <x-admin.filters placeholder="Search methods" :statuses="['active' => 'Active', 'inactive' => 'Inactive']" :create="route('admin.shipping-methods.create')" create-label="Add method" />
    <x-admin.table :headers="['Method', 'Base rate', 'Delivery time', 'Zones', 'Status', 'Actions']" :rows="$methods" empty="No shipping methods found">
        @foreach ($methods as $method)<tr class="hover:bg-slate-50"><td class="table-td"><span class="font-semibold">{{ $method->name }}</span><span class="block text-xs text-slate-500">{{ $method->code }}</span></td><td class="table-td">{{ money($method->base_rate) }}</td><td class="table-td">{{ $method->estimateLabel() }}</td><td class="table-td">{{ $method->zones_count }}</td><td class="table-td"><x-status-badge :status="$method->is_active ? 'active' : 'inactive'" /></td><x-admin.actions :name="$method->name" :edit="route('admin.shipping-methods.edit', $method)" :delete="route('admin.shipping-methods.destroy', $method)" confirm="Delete this method and all of its zones?" /></tr>@endforeach
    </x-admin.table>
</x-admin-layout>
