<x-admin-layout title="Payments">
    <x-admin.filters placeholder="Order, customer or transaction" :statuses="$statuses->all()">
        <div><label for="filter-gateway" class="sr-only">Payment method</label><select id="filter-gateway" name="gateway" class="!w-auto"><option value="">All methods</option>@foreach ($gateways as $id => $name)<option value="{{ $id }}" @selected((int) request('gateway') === $id)>{{ $name }}</option>@endforeach</select></div>
        <x-admin.date-range />
    </x-admin.filters>
    <x-admin.table :headers="['#', 'Order', 'Method', 'Amount', 'Gateway reference', 'Date', 'Status', 'Actions']" :rows="$payments" empty="No payments found">
        @foreach ($payments as $payment)<tr class="hover:bg-slate-50"><td class="table-td">{{ $payment->id }}</td><td class="table-td"><span class="font-semibold">{{ $payment->order?->order_number }}</span><span class="block text-xs text-slate-500">{{ $payment->order?->customer_name }}</span></td><td class="table-td">{{ $payment->gateway?->name }}</td><td class="table-td font-semibold">{{ money($payment->amount) }}</td><td class="table-td">{{ $payment->gateway_transaction_id ?? '–' }}</td><td class="table-td">{{ $payment->created_at->format('d M Y, h:i A') }}</td><td class="table-td"><x-status-badge :status="$payment->status" /></td><x-admin.actions :name="'payment '.$payment->id" :view="route('admin.payments.show', $payment)" /></tr>@endforeach
    </x-admin.table>
</x-admin-layout>
