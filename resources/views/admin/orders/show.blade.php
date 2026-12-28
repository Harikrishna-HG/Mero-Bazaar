<x-admin-layout :title="'Order '.$order->order_number">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2"><x-status-badge :status="$order->status" :label="$order->statusLabel()" /><x-status-badge :status="$order->payment_status" :label="$order->paymentStatusLabel()" /><span class="text-sm text-slate-600">{{ $order->created_at->format('d M Y, h:i A') }}</span></div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.orders.invoice', $order) }}" class="btn-outline btn-sm">Invoice PDF</a>
            @if ($order->payment_method === 'cod' && in_array($order->payment_status, ['pending', 'failed'], true) && $order->status !== 'cancelled')<form method="POST" action="{{ route('admin.orders.collect-cash', $order) }}" x-data @submit="confirm('Record that {{ money($order->total_amount) }} was collected in cash?') || $event.preventDefault()">@csrf<button class="btn-primary btn-sm">Record cash collected</button></form>@endif
            @if ($order->payment_method !== 'cod' && in_array($order->payment_status, ['pending', 'failed'], true) && $order->status !== 'cancelled')<form method="POST" action="{{ route('admin.orders.switch-to-cod', $order) }}" x-data @submit="confirm('Change this order to Cash on Delivery?') || $event.preventDefault()">@csrf<button class="btn-outline btn-sm">Switch to Cash on Delivery</button></form>@endif
            @if ($refundable > 0)<a href="{{ route('admin.refunds.create', $order) }}" class="btn-outline btn-sm">Refund</a>@endif
        </div>
    </div>
    <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_360px]">
        <div class="space-y-6">
            <x-admin.panel title="Items"><x-order-items :order="$order" /><x-order-totals :order="$order" class="border-t border-slate-200 pt-4" /></x-admin.panel>
            <x-admin.panel title="Payments">
                <ul class="divide-y divide-slate-100 text-sm">
                    @forelse ($order->paymentTransactions as $payment)<li class="flex flex-wrap items-center justify-between gap-2 py-2"><a href="{{ route('admin.payments.show', $payment) }}" class="font-medium text-brand-700 hover:underline">{{ $payment->gateway?->name }} #{{ $payment->id }}</a><span class="flex items-center gap-3">{{ money($payment->amount) }} <x-status-badge :status="$payment->status" /></span></li>@empty<li class="text-slate-600">No payment attempts.</li>@endforelse
                    @foreach ($order->refunds as $refund)<li class="flex flex-wrap items-center justify-between gap-2 py-2"><a href="{{ route('admin.refunds.show', $refund) }}" class="font-medium text-brand-700 hover:underline">Refund {{ $refund->refund_number }}</a><span class="flex items-center gap-3">-{{ money($refund->amount) }} <x-status-badge :status="$refund->status" /></span></li>@endforeach
                </ul>
            </x-admin.panel>
            <x-admin.panel title="Delivery">
                <form method="POST" action="{{ route('admin.orders.shipment', $order) }}" class="grid gap-4 sm:grid-cols-2">
                    @csrf @method('PATCH')
                    <x-form.input name="carrier" label="Courier" :value="$order->shipment?->carrier" maxlength="80" />
                    <x-form.input name="tracking_number" label="Tracking reference" :value="$order->shipment?->tracking_number" maxlength="80" />
                    @if (in_array($order->shipment?->status, ['delivered', 'returned'], true))<input type="hidden" name="status" value="shipped"><p class="self-center text-sm">Shipment status: <strong>{{ $order->shipment->statusLabel() }}</strong></p>@else<x-form.select name="status" id="shipment-status" label="Shipment status" :options="['pending' => 'Pending', 'packed' => 'Packed', 'shipped' => 'Shipped', 'in_transit' => 'In transit', 'failed' => 'Delivery failed']" :value="$order->shipment?->status ?? 'pending'" required />@endif
                    <x-form.input name="estimated_delivery_at" label="Expected delivery" type="date" :value="$order->shipment?->estimated_delivery_at?->format('Y-m-d')" />
                    <div class="sm:col-span-2"><x-form.input name="notes" label="Delivery notes" :value="$order->shipment?->notes" maxlength="500" /></div>
                    <div><button class="btn-outline" @disabled(in_array($order->status, ['cancelled', 'returned'], true))>Save delivery details</button></div>
                </form>
            </x-admin.panel>
        </div>
        <div class="space-y-6">
            <x-admin.panel title="Update status">
                @if ($transitions->isEmpty())<p class="text-sm text-slate-600">This order is closed. Its status cannot change.</p>@else
                    <form method="POST" action="{{ route('admin.orders.status', $order) }}" class="space-y-4">
                        @csrf @method('PATCH')
                        <x-form.select name="status" label="New status" :options="$transitions" required />
                        <x-form.input name="note" label="Note to the customer" maxlength="190" help="Required when cancelling." />
                        <button class="btn-primary w-full">Update status</button>
                        @if ($order->payment_method === 'cod' && $transitions->has('delivered'))<p class="text-xs text-slate-500">Marking a Cash on Delivery order as delivered also records the cash as collected.</p>@endif
                    </form>
                @endif
            </x-admin.panel>
            <x-admin.panel title="Customer"><div class="text-sm leading-relaxed">@if ($order->user)<a href="{{ route('admin.customers.show', $order->user) }}" class="font-semibold text-brand-700 hover:underline">{{ $order->customer_name }}</a>@else{{ $order->customer_name }}@endif<br>{{ $order->customer_email }}<br>{{ $order->customer_phone }}<br><br>{{ $order->addressSummary() }}<br>{{ $order->shipping_method_name }}@if ($order->notes)<br><br><strong>Customer note:</strong> {{ $order->notes }}@endif</div></x-admin.panel>
            @if ($order->returnRequests->isNotEmpty())<x-admin.panel title="Returns">@foreach ($order->returnRequests as $return)<a href="{{ route('admin.returns.show', $return) }}" class="flex justify-between text-sm text-brand-700 hover:underline">{{ $return->return_number }} <x-status-badge :status="$return->status" /></a>@endforeach</x-admin.panel>@endif
            <x-admin.panel title="Internal notes"><form method="POST" action="{{ route('admin.orders.notes', $order) }}" class="space-y-3">@csrf @method('PATCH')<x-form.textarea name="admin_notes" label="Only administrators see this" :value="$order->admin_notes" rows="3" maxlength="2000" /><button class="btn-outline btn-sm">Save notes</button></form></x-admin.panel>
            <x-admin.panel title="History"><x-order-timeline :order="$order" /></x-admin.panel>
        </div>
    </div>
</x-admin-layout>
