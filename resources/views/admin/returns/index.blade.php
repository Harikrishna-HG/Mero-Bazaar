<x-admin-layout title="Returns">
    <x-admin.filters placeholder="Return, order or customer" :statuses="collect(App\Models\ReturnRequest::STATUSES)->mapWithKeys(fn ($s) => [$s => ucfirst($s)])->all()" />
    <x-admin.table :headers="['Return', 'Order', 'Customer', 'Reason', 'Value', 'Date', 'Status', 'Actions']" :rows="$returns" empty="No return requests">
        @foreach ($returns as $return)<tr class="hover:bg-slate-50"><td class="table-td font-semibold">{{ $return->return_number }}</td><td class="table-td">{{ $return->order?->order_number }}</td><td class="table-td">{{ $return->user?->name }}</td><td class="table-td">{{ $return->reason }}</td><td class="table-td">{{ money((int) $return->refund_amount) }}</td><td class="table-td">{{ $return->created_at->format('d M Y') }}</td><td class="table-td"><x-status-badge :status="$return->status" /></td><x-admin.actions :name="$return->return_number" :view="route('admin.returns.show', $return)" /></tr>@endforeach
    </x-admin.table>
</x-admin-layout>
