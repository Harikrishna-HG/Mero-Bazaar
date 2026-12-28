<x-admin-layout :title="$customer->name">
    <div class="mb-5 flex items-center justify-between"><x-status-badge :status="$customer->is_active ? 'active' : 'inactive'" /><a href="{{ route('admin.customers.edit', $customer) }}" class="btn-primary btn-sm">Edit</a></div>
    <div class="grid gap-6 xl:grid-cols-2">
        <x-admin.panel title="Account"><x-admin.details :items="['E-mail' => $customer->email, 'E-mail verified' => $customer->email_verified_at?->format('d M Y') ?? 'No', 'Phone' => $customer->phone, 'Joined' => $customer->created_at->format('d M Y'), 'Last login' => $customer->last_login_at?->format('d M Y, h:i A'), 'Paid orders' => money($spent), 'Orders' => (string) $customer->orders_count, 'Reviews' => (string) $customer->reviews_count, 'Returns' => (string) $customer->return_requests_count]" /></x-admin.panel>
        <x-admin.panel title="Addresses"><ul class="space-y-3 text-sm">@forelse ($customer->addresses as $address)<li><strong>{{ $address->label }}</strong>{{ $address->is_default ? ' (default)' : '' }}<br>{{ $address->full_name }}, {{ $address->phone }}<br>{{ $address->formatted() }}</li>@empty<li class="text-slate-600">No saved addresses.</li>@endforelse</ul></x-admin.panel>
    </div>
    <h2 class="mb-3 mt-6 font-bold">Orders</h2>
    <x-admin.table :headers="['Order', 'Date', 'Total', 'Payment', 'Status']" :rows="$orders" empty="No orders yet">
        @foreach ($orders as $order)<tr><td class="table-td"><a href="{{ route('admin.orders.show', $order) }}" class="font-semibold text-brand-700 hover:underline">{{ $order->order_number }}</a></td><td class="table-td">{{ $order->created_at->format('d M Y') }}</td><td class="table-td">{{ money($order->total_amount) }}</td><td class="table-td"><x-status-badge :status="$order->payment_status" :label="$order->paymentStatusLabel()" /></td><td class="table-td"><x-status-badge :status="$order->status" /></td></tr>@endforeach
    </x-admin.table>
</x-admin-layout>
