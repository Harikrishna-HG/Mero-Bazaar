<x-admin-layout title="Refunds">
    <x-admin.filters placeholder="Refund, order or reference" :statuses="collect(App\Models\Refund::STATUSES)->mapWithKeys(fn ($s) => [$s => ucfirst($s)])->all()" />
    <p class="-mt-2 mb-4 text-sm text-slate-600">To create a refund, open the paid order and choose Refund. Refund records cannot be edited or deleted.</p>
    <x-admin.table :headers="['Refund', 'Order', 'Amount', 'Method', 'Reference', 'By', 'Date', 'Status', 'Actions']" :rows="$refunds" empty="No refunds">
        @foreach ($refunds as $refund)<tr class="hover:bg-slate-50"><td class="table-td font-semibold">{{ $refund->refund_number }}</td><td class="table-td">{{ $refund->order?->order_number }}</td><td class="table-td font-semibold">{{ money($refund->amount) }}</td><td class="table-td">{{ ucfirst($refund->method) }}</td><td class="table-td">{{ $refund->gateway_reference ?? '–' }}</td><td class="table-td">{{ $refund->processor?->name }}</td><td class="table-td">{{ $refund->created_at->format('d M Y') }}</td><td class="table-td"><x-status-badge :status="$refund->status" /></td><x-admin.actions :name="$refund->refund_number" :view="route('admin.refunds.show', $refund)" /></tr>@endforeach
    </x-admin.table>
</x-admin-layout>
