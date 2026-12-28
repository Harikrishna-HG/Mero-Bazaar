<x-admin-layout title="Orders">
    <x-admin.filters placeholder="Order, name, e-mail or phone" :statuses="$statuses->all()">
        <div><label for="filter-payment" class="sr-only">Payment status</label><select id="filter-payment" name="payment" class="!w-auto"><option value="">Any payment</option>@foreach ($paymentStatuses as $value => $label)<option value="{{ $value }}" @selected(request('payment') === $value)>{{ $label }}</option>@endforeach</select></div>
        <x-admin.date-range />
    </x-admin.filters>
    <x-admin.table :headers="['Order', 'Customer', 'Date', 'Items', 'Total', 'Payment', 'Status', 'Actions']" :rows="$orders" empty="No orders found">
        @foreach ($orders as $order)<tr class="hover:bg-slate-50"><td class="table-td"><a href="{{ route('admin.orders.show', $order) }}" class="font-semibold hover:text-brand-700">{{ $order->order_number }}</a></td><td class="table-td">{{ $order->customer_name }}<span class="block text-xs text-slate-500">{{ $order->customer_phone }}</span></td><td class="table-td">{{ $order->created_at->format('d M Y') }}</td><td class="table-td">{{ $order->items_count }}</td><td class="table-td font-semibold">{{ money($order->total_amount) }}</td><td class="table-td"><x-status-badge :status="$order->payment_status" :label="$order->paymentStatusLabel()" /><span class="mt-1 block text-xs uppercase text-slate-500">{{ $order->payment_method }}</span></td><td class="table-td"><x-status-badge :status="$order->status" /></td><x-admin.actions :name="$order->order_number" :view="route('admin.orders.show', $order)" /></tr>@endforeach
    </x-admin.table>
</x-admin-layout>
