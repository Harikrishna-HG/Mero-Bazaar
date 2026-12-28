<x-account-layout :title="'Order '.$order->order_number">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div><h1 class="text-xl font-extrabold">Order {{ $order->order_number }}</h1><p class="text-sm text-slate-600">Placed {{ $order->created_at->format('d M Y, h:i A') }}</p></div>
        <div class="flex flex-wrap gap-2"><a href="{{ route('account.orders.invoice', $order) }}" class="btn-outline btn-sm">Download invoice</a>@if ($canReturn)<a href="{{ route('account.returns.create', $order) }}" class="btn-outline btn-sm">Return items</a>@endif</div>
    </div>
    @if ($order->canRetryPayment())
        <div class="mt-5 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900"><span>Payment is not complete.@if ($order->reserved_until) Your items are held until {{ $order->reserved_until->format('h:i A') }}.@endif</span><a href="{{ route('payment.show', $order->order_number) }}" class="btn-primary btn-sm">Pay now</a></div>
    @endif
    <section class="card mt-5 space-y-5 p-5"><x-order-progress :order="$order" /><x-shipment-details :shipment="$order->shipment" /></section>
    <div class="mt-5 grid gap-5 xl:grid-cols-[minmax(0,1fr)_320px]">
        <section class="card p-5"><h2 class="font-bold">Items</h2><x-order-items :order="$order" /><x-order-totals :order="$order" class="border-t border-slate-200 pt-4" /></section>
        <div class="space-y-5">
            <section class="card p-5 text-sm">
                <h2 class="font-bold">Payment</h2>
                <p class="mt-2 flex items-center gap-2"><span class="uppercase">{{ $order->payment_method }}</span><x-status-badge :status="$order->payment_status" :label="$order->paymentStatusLabel()" /></p>
                @foreach ($order->refunds as $refund)<p class="mt-2 text-slate-600">Refund {{ $refund->refund_number }}: {{ money($refund->amount) }}, {{ $refund->status }}</p>@endforeach
            </section>
            <section class="card p-5 text-sm"><h2 class="font-bold">Delivery address</h2><p class="mt-2 text-slate-700">{{ $order->customer_name }}<br>{{ $order->customer_phone }}<br>{{ $order->addressSummary() }}</p></section>
            @if ($order->returnRequests->isNotEmpty())
                <section class="card p-5 text-sm"><h2 class="font-bold">Returns</h2>@foreach ($order->returnRequests as $return)<a href="{{ route('account.returns.show', $return) }}" class="mt-2 flex justify-between text-brand-700 hover:underline">{{ $return->return_number }} <x-status-badge :status="$return->status" /></a>@endforeach</section>
            @endif
        </div>
    </div>
    <section class="card mt-5 p-5"><h2 class="mb-4 font-bold">History</h2><x-order-timeline :order="$order" /></section>
    @if (! $order->isPaid() && in_array($order->status, ['pending', 'confirmed'], true))
        <details class="card mt-5 p-5">
            <summary class="cursor-pointer text-sm font-semibold text-rose-700">Cancel this order</summary>
            <form method="POST" action="{{ route('account.orders.cancel', $order) }}" class="mt-4 space-y-4">@csrf<x-form.input name="reason" label="Reason for cancelling" required maxlength="190" /><button class="btn-danger">Cancel order</button></form>
        </details>
    @endif
</x-account-layout>
