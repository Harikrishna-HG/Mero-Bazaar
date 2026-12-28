<x-admin-layout title="Shipping zones">
    <x-admin.filters placeholder="Name, province or district" :statuses="['active' => 'Active', 'inactive' => 'Inactive']" :create="route('admin.shipping-zones.create')" create-label="Add zone" />
    <x-admin.table :headers="['Zone', 'Method', 'Area', 'Rate', 'Free above', 'Status', 'Actions']" :rows="$zones" empty="No shipping zones found">
        @foreach ($zones as $zone)<tr class="hover:bg-slate-50"><td class="table-td font-semibold">{{ $zone->name }}</td><td class="table-td">{{ $zone->method?->name }}</td><td class="table-td">{{ $zone->district ? $zone->district.', ' : '' }}{{ $zone->province ?? 'All Nepal' }}</td><td class="table-td">{{ money($zone->rate) }}</td><td class="table-td">{{ $zone->free_shipping_threshold ? money($zone->free_shipping_threshold) : 'Store default' }}</td><td class="table-td"><x-status-badge :status="$zone->is_active ? 'active' : 'inactive'" /></td><x-admin.actions :name="$zone->name" :edit="route('admin.shipping-zones.edit', $zone)" :delete="route('admin.shipping-zones.destroy', $zone)" /></tr>@endforeach
    </x-admin.table>
</x-admin-layout>
